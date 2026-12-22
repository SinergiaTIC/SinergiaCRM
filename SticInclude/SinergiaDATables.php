<?php
/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by the
 * Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU Affero General Public License for more
 * details.
 *
 * You should have received a copy of the GNU Affero General Public License along with
 * this program; if not, see http://www.gnu.org/licenses or write to the Free
 * Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA
 * 02110-1301 USA.
 *
 * You can contact SinergiaTIC Association at email address info@sinergiacrm.org.
 */

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * SinergiaDATables
 *
 * Publishes the SinergiaDA data tables of the modules configured in
 * `stic_sinergiada.publish_as_table`. It is invoked from
 * ExternalReporting::createViews() (SticInclude/SinergiaDA.php) so that all the
 * table publishing logic lives apart from the rest of the rebuild code.
 *
 * Publishing modes:
 *
 * 1) Full rebuild (shadow table + atomic swap)
 *    - For every published object (the module table and its autorelationship
 *      tables) a shadow table `sda_<object>__build` is created with
 *      `CREATE TABLE ... AS SELECT`, and all its indexes are built in a single
 *      `ALTER TABLE ... ADD INDEX, ADD INDEX, ...` statement, so the data set
 *      is read and processed only once.
 *    - Once every shadow table of the module is ready, the swap is performed
 *      with `RENAME TABLE sda_x TO sda_x__old, sda_x__build TO sda_x`, which is
 *      atomic in MariaDB: consumers never see a half-built or unindexed table
 *      and a failure cannot leave a broken published table behind.
 *    - Published tables survive between rebuilds. To allow this,
 *      ExternalReporting::deleteOldViews() receives the list returned by
 *      publishedObjects() and skips those objects when cleaning up.
 *
 * 2) Incremental refresh (setting `stic_sinergiada.incremental_update`, enabled by default)
 *    - Only records with `date_modified` greater than or equal to
 *      `last_rebuild_utc` (stored in `sda_def_config`) are refreshed. The
 *      comparison is deliberately inclusive (>=) because `date_modified` has
 *      one-second resolution: with a strict comparison, a record modified
 *      exactly at the reference timestamp would never be detected. The
 *      boundary record is reprocessed once, which is harmless (REPLACE INTO
 *      is idempotent):
 *        * modified records are re-materialized from the same SELECT used by
 *          the full rebuild and written with `REPLACE INTO` (batched),
 *        * soft-deleted records are removed from the published table,
 *        * changes in relationship join tables refresh the FK columns of the
 *          module table and the autorelationship tables,
 *        * changes in related modules (relate display columns) and in the
 *          e-mail address tables refresh the owning records whose published
 *          columns are denormalized through LEFT JOINs, even when the owning
 *          record itself has not changed.
 *    - Any precondition failure (first run, model or structure change detected
 *      through a per-object signature stored in `sda_def_config`, missing
 *      `date_modified` column, published table built with a different storage
 *      engine...) or any SQL error falls back to a full rebuild, so published
 *      tables never end up stale.
 *
 * Known limitations of the incremental mode:
 *    - Columns built with custom SQL expressions or joins that are not relate
 *      fields, link fields or the primary e-mail (e.g. the custom
 *      campaign_log view columns) are not refreshed when the joined records
 *      change; they are refreshed when the owning record changes or on the
 *      next full rebuild.
 *    - Records hard-deleted directly in the database (outside the CRM) are not
 *      detected by `date_modified`. When such a record is incidentally found
 *      through a relationship join table change, its published row is purged.
 *
 * Timestamp note: `date_modified` is stored in UTC by the CRM
 * (TimeDate::nowDb()), so the incremental comparison uses `last_rebuild_utc`,
 * captured with gmdate() at the beginning of the rebuild and stored once every
 * processed module has been successfully refreshed.
 */
class SinergiaDATables
{
    // Preferred storage engine for published tables (Aria is available on MariaDB,
    // which is the required database server for SinergiaCRM; MyISAM is the fallback).
    const PREFERRED_ENGINE = 'ARIA';
    const FALLBACK_ENGINE = 'MYISAM';

    // Suffixes for the shadow (build) and replaced (old) tables.
    const BUILD_SUFFIX = '__build';
    const OLD_SUFFIX = '__old';

    // Incremental refresh limits.
    const INCREMENTAL_BATCH_SIZE = 5000;   // ids per REPLACE/DELETE statement
    const INCREMENTAL_LOOKUP_CHUNK = 1000; // ids per "deleted flag" lookup
    const MAX_INCREMENTAL_CHANGES = 100000; // above this, fall back to a full rebuild

    // Session buffer overrides used while building tables. They are maxima:
    // memory is only allocated on demand, so raising them is safe. They are
    // restored after each module to avoid leaking into other queries of the
    // (possibly persistent) connection.
    const SESSION_BUFFERS = [
        'tmp_table_size' => '268435456',        // 256M - keeps the GROUP BY temp table in memory
        'max_heap_table_size' => '268435456',   // 256M - must be >= tmp_table_size for in-memory temp tables
        'sort_buffer_size' => '67108864',       // 64M  - filesort used by the GROUP BY
        'aria_sort_buffer_size' => '268435456', // 256M - index build on Aria tables
    ];

    // sda_def_config keys: incremental reference timestamp and per-object model signature.
    const CONFIG_TS_KEY = 'last_rebuild_utc';
    const CONFIG_SIG_PREFIX = 'sig_';

    /** @var DBManager */
    private $db;

    /** @var string Storage engine actually used for published tables */
    private $engine;

    /** @var string HTML debug output returned to the caller */
    private $info = '';

    /** @var string UTC timestamp captured at the beginning of the rebuild run */
    private $runTimestampUtc = '';

    /** @var bool Whether incremental refresh is enabled (setting, enabled by default) */
    private $incrementalEnabled = false;

    /** @var bool True when the run processes a single module ($_REQUEST['only']) */
    private $debugOnlyRun = false;

    /** @var array Persistent state loaded from sda_def_config: ['lastRebuildUtc' => string, 'signatures' => [configKey => md5]] */
    private $storedState = ['lastRebuildUtc' => '', 'signatures' => []];

    /** @var array Signatures computed during this run, keyed by config key */
    private $collectedSignatures = [];

    /** @var array Per-object signature cache for the current publish call */
    private $signatureCache = [];

    /** @var array Cache of column existence checks: "table.column" => bool */
    private $columnCache = [];

    /** @var array Publish result per module name: true (success) / false (failure) */
    private $results = [];

    /** @var array Per-module publish statistics (rows published/added/updated/removed) used by the run summary */
    private $runStats = [];

    /** @var array Original session buffer values captured before overriding them */
    private $originalBuffers = [];

    public function __construct()
    {
        $this->db = DBManagerFactory::getInstance();
        $this->engine = $this->detectEngine();
    }

    /**
     * Detects the storage engine to use for published tables. Aria is preferred;
     * MyISAM is used as a fallback when the server does not provide Aria.
     *
     * @return string
     */
    private function detectEngine()
    {
        $row = $this->db->fetchOne("SELECT support FROM information_schema.engines WHERE engine = '" . self::PREFERRED_ENGINE . "'");
        if (!empty($row) && in_array(strtoupper((string) $row['support']), ['YES', 'DEFAULT'], true)) {
            return self::PREFERRED_ENGINE;
        }
        return self::FALLBACK_ENGINE;
    }

    /**
     * Sets the UTC timestamp captured at the beginning of the rebuild run. It is
     * stored at the end of the run (runComplete) only when every processed table
     * module succeeded, so records modified during the run are never skipped.
     *
     * @param string $timestampUtc UTC timestamp in 'Y-m-d H:i:s' format
     * @return void
     */
    public function setRunTimestamp($timestampUtc)
    {
        $this->runTimestampUtc = $timestampUtc;
    }

    /**
     * Enables/disables the incremental refresh mode (setting, enabled by default).
     *
     * @param bool $enabled
     * @return void
     */
    public function setIncrementalEnabled($enabled)
    {
        $this->incrementalEnabled = !empty($enabled);
    }

    /**
     * Marks the run as a debug-only run ($_REQUEST['only'] present). In that case
     * the incremental timestamp is never advanced, so the modules skipped in the
     * debug run are fully refreshed later.
     *
     * @param bool $flag
     * @return void
     */
    public function setDebugOnlyRun($flag)
    {
        $this->debugOnlyRun = !empty($flag);
    }

    /**
     * Loads the persistent incremental state (reference timestamp and per-object
     * signatures) from sda_def_config. Must be called BEFORE resetMetadataTables()
     * empties the config table, i.e. at the very beginning of createViews().
     *
     * @return void
     */
    public function loadState()
    {
        $this->storedState = ['lastRebuildUtc' => '', 'signatures' => []];

        if (!$this->objectInfo('sda_def_config')) {
            // First ever run (or missing metadata table): nothing to load.
            return;
        }

        $res = $this->db->query("SELECT `key`, `value` FROM sda_def_config");
        if (!$res) {
            return;
        }
        while ($row = $this->db->fetchByAssoc($res, false)) {
            if ($row['key'] === self::CONFIG_TS_KEY) {
                $this->storedState['lastRebuildUtc'] = (string) $row['value'];
            } elseif (strpos($row['key'], self::CONFIG_SIG_PREFIX) === 0) {
                $this->storedState['signatures'][$row['key']] = (string) $row['value'];
            }
        }
        $this->freeResult($res);
    }

    /**
     * Returns the exact list of database objects published for a table-mode
     * module: the main table plus one table per autorelationship. Used by
     * ExternalReporting::deleteOldViews() to keep published objects alive
     * between rebuilds.
     *
     * The autorelationship detection mirrors the logic of the module loop in
     * ExternalReporting::createViews() so the names always match the objects
     * that will be created later in the same run.
     *
     * @param string $moduleName Module name (e.g. 'Contacts')
     * @param string $tableName Source table name (e.g. 'contacts')
     * @param array $excludedAutoRelationships Pairs 'Module:link' excluded in ExternalReporting
     * @return array Object names starting with 'sda_'
     */
    public static function publishedObjects($moduleName, $tableName, array $excludedAutoRelationships = [])
    {
        $objects = ['sda_' . $tableName];

        $bean = BeanFactory::getBean($moduleName);
        if (empty($bean)) {
            return $objects;
        }

        $fieldDefs = $bean->getFieldDefinitions();
        foreach ($fieldDefs as $field) {
            if (($field['type'] ?? null) !== 'relate') {
                continue;
            }

            $fieldName = $field['name'] ?? '';

            // A display-only relate field that shares its id_name with a sibling FK
            // relate field is skipped by ExternalReporting, so its autorelationship
            // is never created either.
            if (($field['rname'] ?? null) !== 'id' && !empty($field['id_name'])) {
                $hasFkSibling = false;
                foreach ($fieldDefs as $siblingField) {
                    if (($siblingField['type'] ?? null) === 'relate'
                        && ($siblingField['id_name'] ?? null) === $field['id_name']
                        && ($siblingField['rname'] ?? null) === 'id') {
                        $hasFkSibling = true;
                        break;
                    }
                }
                if ($hasFkSibling) {
                    continue;
                }
            }

            if ($fieldName === 'assigned_user_name') {
                continue;
            }

            $link = $field['link'] ?? '';
            if ($fieldName === 'account_id' && $moduleName === 'Contacts') {
                $link = 'accounts_contacts';
            }
            if (empty($link)) {
                continue;
            }

            // Only self-referencing relationships (autorelationships) generate objects
            if (($field['module'] ?? null) !== $moduleName) {
                continue;
            }

            if (in_array("{$moduleName}:{$link}", $excludedAutoRelationships)) {
                continue;
            }

            $objects[] = self::truncateMiddle('sda_' . $tableName . '_' . $link, 64);
        }

        return array_values(array_unique($objects));
    }

    /**
     * Publishes (fully or incrementally) all the objects of a table-mode module.
     *
     * @param string $moduleName Module name
     * @param string $tableName Source table name
     * @param array $objects List of objects to publish. Each item:
     *               - objectName: string, final published name (e.g. 'sda_contacts')
     *               - select: string, plain SELECT statement that materializes the object
     *                 (main objects end with GROUP BY m.id, autorelationship objects end
     *                 with the WHERE clause)
     *               - indexes: array of ['name' => string, 'column' => string, 'unique' => bool]
     * @return string HTML debug output to be appended to the caller's info
     */
    public function publishModule($moduleName, $tableName, array $objects)
    {
        $this->info = '';
        $this->signatureCache = [];
        $moduleStart = microtime(true);

        $this->info .= '<div class="sda-subsection">Published table: ' . count($objects) . ' object(s)</div>';

        $this->setSessionBuffers();

        $stats = false;
        $mode = 'full rebuild';
        if ($this->canIncremental($moduleName, $tableName, $objects)) {
            $stats = $this->refreshIncremental($moduleName, $tableName, $objects);
            if ($stats !== false) {
                $mode = 'incremental refresh';
                $this->collectSignatures($objects);
            } else {
                $this->info .= '<div class="sda-error">Incremental refresh failed. Falling back to a full rebuild.</div>';
                $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Incremental refresh failed for module {$moduleName}. Falling back to a full rebuild.");
            }
        }

        if ($stats === false) {
            $stats = $this->rebuildFull($objects);
            if ($stats !== false) {
                $this->collectSignatures($objects);
            }
        }

        $success = $stats !== false;
        $this->results[$moduleName] = $success;
        if ($success) {
            $this->runStats[$moduleName] = $stats;
        }
        $this->restoreSessionBuffers();

        $moduleTotalTime = round(microtime(true) - $moduleStart, 2);
        if ($success) {
            $this->info .= '<div class="sda-detail"><b>Mode:</b> ' . $mode . " ({$moduleTotalTime} s.)</div>";
        }
        return $this->info;
    }

    /**
     * Ends the run: merges the collected signatures with the previously stored
     * ones and persists everything in sda_def_config (which is recreated empty
     * on each run), so the state survives for the next run.
     *
     * The incremental timestamp is advanced (to the value captured at the
     * beginning of the run) only when the run actually processed table modules
     * and all of them succeeded, and never in debug-only runs. Runs limited to
     * views re-persist the previously loaded state unchanged.
     *
     * @param string $rebuildFilter 'views', 'tables' or 'all'
     * @return string HTML debug output to be appended to the caller's info
     */
    public function runComplete($rebuildFilter = 'all')
    {
        $this->info = '';

        // Global summary of the modules published as tables during this run:
        // rows published (full rebuild) and rows added/updated/removed
        // (incremental refresh).
        if (!empty($this->runStats)) {
            $cellStyle = 'style="padding:2px 12px;text-align:right;border-bottom:1px solid #ddd;"';
            $headStyle = 'style="padding:4px 12px;text-align:right;border-bottom:2px solid #999;"';
            $leftCellStyle = 'style="padding:2px 12px;text-align:left;border-bottom:1px solid #ddd;"';
            $leftHeadStyle = 'style="padding:4px 12px;text-align:left;border-bottom:2px solid #999;"';

            $totals = ['published' => 0, 'added' => 0, 'updated' => 0, 'removed' => 0];
            $this->info .= '<h2>Published tables summary</h2>';
            $this->info .= '<table class="sda-summary">';
            $this->info .= '<tr>'
                . '<th ' . $leftHeadStyle . '>Module</th>'
                . '<th ' . $leftHeadStyle . '>Mode</th>'
                . '<th ' . $headStyle . '>Rows published</th>'
                . '<th ' . $headStyle . '>Rows added</th>'
                . '<th ' . $headStyle . '>Rows updated</th>'
                . '<th ' . $headStyle . '>Rows removed</th>'
                . '</tr>';
            foreach ($this->runStats as $moduleName => $stats) {
                $modeLabel = $stats['mode'] === 'full' ? 'Full rebuild' : 'Incremental refresh';
                $this->info .= '<tr>'
                    . '<td ' . $leftCellStyle . '>' . $moduleName . '</td>'
                    . '<td ' . $leftCellStyle . '>' . $modeLabel . '</td>'
                    . '<td ' . $cellStyle . '>' . ($stats['mode'] === 'full' ? $this->formatCount($stats['published']) : '-') . '</td>'
                    . '<td ' . $cellStyle . '>' . ($stats['mode'] !== 'full' ? $this->formatCount($stats['added']) : '-') . '</td>'
                    . '<td ' . $cellStyle . '>' . ($stats['mode'] !== 'full' ? $this->formatCount($stats['updated']) : '-') . '</td>'
                    . '<td ' . $cellStyle . '>' . ($stats['mode'] !== 'full' ? $this->formatCount($stats['removed']) : '-') . '</td>'
                    . '</tr>';
                if ($stats['mode'] === 'full') {
                    $totals['published'] += (int) $stats['published'];
                } else {
                    $totals['added'] += (int) $stats['added'];
                    $totals['updated'] += (int) $stats['updated'];
                    $totals['removed'] += (int) $stats['removed'];
                }
            }
            $this->info .= '<tr>'
                . '<td ' . $leftCellStyle . '><b>Total</b></td>'
                . '<td ' . $leftCellStyle . '></td>'
                . '<td ' . $cellStyle . '><b>' . ($totals['published'] > 0 ? $this->formatCount($totals['published']) : '-') . '</b></td>'
                . '<td ' . $cellStyle . '><b>' . ($totals['added'] > 0 ? $this->formatCount($totals['added']) : '-') . '</b></td>'
                . '<td ' . $cellStyle . '><b>' . ($totals['updated'] > 0 ? $this->formatCount($totals['updated']) : '-') . '</b></td>'
                . '<td ' . $cellStyle . '><b>' . ($totals['removed'] > 0 ? $this->formatCount($totals['removed']) : '-') . '</b></td>'
                . '</tr>';
            $this->info .= '</table>';
        }

        // Start from the previously stored state (kept for objects not touched
        // during this run) and merge this run's signatures on top of it.
        $persist = $this->storedState['signatures'];
        foreach ($this->collectedSignatures as $configKey => $signature) {
            $persist[$configKey] = $signature;
        }

        $tablesProcessedSuccessfully = !empty($this->results)
            && !in_array(false, $this->results, true)
            && $rebuildFilter !== 'views'
            && !$this->debugOnlyRun;

        if ($tablesProcessedSuccessfully && $this->runTimestampUtc !== '') {
            // Everything was refreshed against this timestamp: records modified
            // after it (even during the run) will be picked up by the next run.
            $persist[self::CONFIG_TS_KEY] = $this->runTimestampUtc;
        } else {
            // Tables were not (fully) refreshed: keep the previous timestamp so
            // no change is skipped in the next run.
            if ($this->storedState['lastRebuildUtc'] !== '') {
                $persist[self::CONFIG_TS_KEY] = $this->storedState['lastRebuildUtc'];
            } else {
                unset($persist[self::CONFIG_TS_KEY]);
            }
        }

        if (empty($persist)) {
            return $this->info;
        }

        foreach ($persist as $configKey => $value) {
            $this->db->query("INSERT INTO sda_def_config (`key`, `value`) VALUES ('" . $this->db->quote($configKey) . "', '" . $this->db->quote($value) . "')");
        }

        $tsInfo = '';
        if (isset($persist[self::CONFIG_TS_KEY])) {
            $tsInfo = ' <b>Incremental reference timestamp:</b> ' . $persist[self::CONFIG_TS_KEY] . ($tablesProcessedSuccessfully ? ' (updated)' : ' (kept)');
        }
        $this->info .= '<div class="sda-detail"><b>Published tables state:</b> ' . count($persist) . ' value(s) stored in sda_def_config.' . $tsInfo . '</div>';
        return $this->info;
    }

    /**
     * Collects the signatures of all the objects of a successfully published module.
     *
     * @param array $objects
     * @return void
     */
    private function collectSignatures(array $objects)
    {
        foreach ($objects as $object) {
            $this->collectedSignatures[$this->configSigKey($object['objectName'])] = $this->computeSignature($object);
        }
    }

    /**
     * Config key used to store the model signature of a published object.
     *
     * @param string $objectName
     * @return string
     */
    private function configSigKey($objectName)
    {
        return self::CONFIG_SIG_PREFIX . md5($objectName);
    }

    /**
     * Computes the model signature of a published object: current column/type
     * metadata (sda_def_columns rows of this run), output aliases of the SELECT
     * statement and index definitions. Any structural change (fields added,
     * removed, renamed or type-changed, index changes) modifies the signature
     * and forces a full rebuild.
     *
     * @param array $object
     * @return string md5 signature
     */
    private function computeSignature(array $object)
    {
        $objectName = $object['objectName'];
        if (isset($this->signatureCache[$objectName])) {
            return $this->signatureCache[$objectName];
        }

        $columns = [];
        $res = $this->db->query("SELECT `column`, `type` FROM sda_def_columns WHERE `table` = '" . $this->db->quote($objectName) . "'");
        if ($res) {
            while ($row = $this->db->fetchByAssoc($res, false)) {
                $columns[$row['column']] = $row['type'];
            }
            $this->freeResult($res);
        }
        ksort($columns);

        // Output aliases of the SELECT. Some columns (relate fields resolved
        // through a link) have no sda_def_columns record, so they are taken
        // directly from the SELECT text, which is deterministically built.
        $aliases = [];
        if (preg_match_all('/\bas\b\s*[\'"`]?([A-Za-z0-9_]+)/i', $object['select'], $matches)) {
            $aliases = array_values(array_unique($matches[1]));
        }

        $payload = json_encode(['columns' => $columns, 'aliases' => $aliases, 'indexes' => $object['indexes']]);

        return $this->signatureCache[$objectName] = md5((string) $payload);
    }

    /**
     * Decides whether the module can be refreshed incrementally.
     *
     * @param string $moduleName
     * @param string $tableName
     * @param array $objects
     * @return bool
     */
    private function canIncremental($moduleName, $tableName, array $objects)
    {
        if (!$this->incrementalEnabled) {
            return false;
        }

        if ($this->storedState['lastRebuildUtc'] === '') {
            $this->note('First run for the incremental mode (no reference timestamp): full rebuild required.');
            return false;
        }

        if (!$this->sourceTableHasDateModified($tableName)) {
            $this->note("Source table {$tableName} has no date_modified column: full rebuild required.");
            return false;
        }

        foreach ($objects as $object) {
            $info = $this->objectInfo($object['objectName']);
            if ($info === null) {
                $this->note("Published object {$object['objectName']} not found: full rebuild required.");
                return false;
            }
            if (($info['table_type'] ?? '') !== 'BASE TABLE') {
                $this->note("Published object {$object['objectName']} is not a base table: full rebuild required.");
                return false;
            }
            if (strtoupper((string) ($info['engine'] ?? '')) !== $this->engine) {
                $this->note("Published object {$object['objectName']} uses engine {$info['engine']} instead of {$this->engine}: full rebuild required.");
                return false;
            }
            $storedSignature = $this->storedState['signatures'][$this->configSigKey($object['objectName'])] ?? '';
            if ($storedSignature !== $this->computeSignature($object)) {
                $this->note("Model or structure of {$object['objectName']} changed since the last rebuild: full rebuild required.");
                return false;
            }
        }

        return true;
    }

    /**
     * Refreshes all the objects of a module incrementally.
     *
     * @param array $objects
     * @return bool True on success; false to fall back to a full rebuild
     */
    private function refreshIncremental($moduleName, $tableName, array $objects)
    {
        $timestamp = $this->storedState['lastRebuildUtc'];

        $changed = $this->collectChangedRecords($moduleName, $tableName, $timestamp);
        if ($changed === null) {
            return false;
        }

        $stats = ['mode' => 'incremental', 'objects' => [], 'added' => 0, 'updated' => 0, 'removed' => 0];

        if (empty($changed)) {
            $this->info .= '<div class="sda-ok">No changes since the last refresh (' . $timestamp . ')</div>';
            return $stats;
        }

        $mainObject = $objects[0];
        $autoRelObjects = array_slice($objects, 1);

        $result = $this->applyChangesToObject($mainObject, $changed, true);
        if ($result === false) {
            return false;
        }
        $stats['objects'][$mainObject['objectName']] = $result;
        $stats['added'] += $result['added'];
        $stats['updated'] += $result['updated'];
        $stats['removed'] += $result['removed'];

        foreach ($autoRelObjects as $object) {
            $result = $this->applyChangesToObject($object, $changed, false);
            if ($result === false) {
                return false;
            }
            $stats['objects'][$object['objectName']] = $result;
            $stats['added'] += $result['added'];
            $stats['updated'] += $result['updated'];
            $stats['removed'] += $result['removed'];
        }

        $this->info .= '<div class="sda-ok">Incremental refresh applied to ' . $this->formatCount(count($changed)) . ' changed record(s) since ' . $timestamp . '</div>';
        return $stats;
    }

    /**
     * Collects the ids of the records that changed since the reference timestamp,
     * including records affected by changes in relationship join tables, in
     * related modules (relate display columns) and in the e-mail address tables.
     * All comparisons are inclusive (>=): `date_modified` has one-second
     * resolution, so a record modified exactly at the timestamp must still be
     * detected; the boundary record is reprocessed once, which is harmless.
     *
     * @param string $moduleName
     * @param string $tableName
     * @param string $timestamp
     * @return array|null Map id => bool deleted flag; null when the change set is
     *                    too large or detection fails (full rebuild fallback)
     */
    private function collectChangedRecords($moduleName, $tableName, $timestamp)
    {
        $changed = [];

        // 1) Records of the module itself (modifications, soft-deletes, restores...)
        //    Inclusive comparison (>=): date_modified has one-second resolution,
        //    so a strict > would permanently miss records modified exactly at
        //    the reference timestamp. Boundary records are simply reprocessed
        //    once on the next run.
        $res = $this->db->query("SELECT m.id, m.deleted FROM {$tableName} m WHERE m.date_modified >= '" . $this->db->quote($timestamp) . "'");
        if (!$res) {
            $this->note("Unable to detect changed records in {$tableName}.", true);
            return null;
        }
        while ($row = $this->db->fetchByAssoc($res, false)) {
            if (count($changed) >= self::MAX_INCREMENTAL_CHANGES) {
                $this->note('Too many changed records (' . self::MAX_INCREMENTAL_CHANGES . '+): full rebuild is more efficient.');
                $this->freeResult($res);
                return null;
            }
            $changed[$row['id']] = ((int) $row['deleted']) === 1;
        }
        $this->freeResult($res);

        // 2) Records affected by changes in relationship join tables
        $joinTables = $this->moduleJoinTables($moduleName);
        foreach ($joinTables as $joinTable => $keys) {
            foreach (array_unique($keys) as $key) {
                $res = $this->db->query("SELECT {$key} AS id FROM {$joinTable} WHERE date_modified >= '" . $this->db->quote($timestamp) . "' AND {$key} <> ''");
                if (!$res) {
                    $this->note("Unable to detect changed records in join table {$joinTable}.", true);
                    return null;
                }
                while ($row = $this->db->fetchByAssoc($res, false)) {
                    if (count($changed) >= self::MAX_INCREMENTAL_CHANGES) {
                        $this->note('Too many changed records (' . self::MAX_INCREMENTAL_CHANGES . '+): full rebuild is more efficient.');
                        $this->freeResult($res);
                        return null;
                    }
                    if (!isset($changed[$row['id']])) {
                        $changed[$row['id']] = null; // deleted flag still unknown
                    }
                }
                $this->freeResult($res);
            }
        }

        // 3) Owning records affected by changes in related modules (relate
        //    display columns) and in the e-mail address tables (primary
        //    e-mail column). Those published columns are denormalized through
        //    LEFT JOINs, so they can become stale without the owning record
        //    being touched (e.g. an account rename, a user rename or a change
        //    of the primary e-mail address done outside the owning record).
        $relatedIds = $this->collectRelatedChangedIds($moduleName, $tableName, $timestamp);
        if ($relatedIds === null) {
            return null;
        }
        foreach ($relatedIds as $relatedId) {
            if (!$this->registerChanged($changed, $relatedId, null)) {
                return null;
            }
        }

        // 4) Resolve the unknown deleted flags (records only detected through
        //    join tables or related modules). Records vanished from the source
        //    table are treated as deleted so their published rows are purged.
        $unknown = [];
        foreach ($changed as $id => $deleted) {
            if ($deleted === null) {
                $unknown[] = $id;
            }
        }
        foreach (array_chunk($unknown, self::INCREMENTAL_LOOKUP_CHUNK) as $chunk) {
            $res = $this->db->query("SELECT m.id, m.deleted FROM {$tableName} m WHERE m.id IN (" . $this->idList($chunk) . ")");
            if (!$res) {
                $this->note('Unable to resolve deleted flags of changed records.', true);
                return null;
            }
            $found = [];
            while ($row = $this->db->fetchByAssoc($res, false)) {
                $found[$row['id']] = ((int) $row['deleted']) === 1;
            }
            $this->freeResult($res);
            foreach ($chunk as $id) {
                $changed[$id] = $found[$id] ?? true;
            }
        }

        return $changed;
    }

    /**
     * Collects ids of records of $moduleName whose published columns depend on
     * OTHER records through LEFT JOINs in the generated SELECT:
     *  - relate fields: the related record name is denormalized via LEFT JOIN
     *    on the FK column. When the related record changes (rename,
     *    soft-delete...), every owner pointing to it must be refreshed, even
     *    though the owner itself did not change.
     *  - primary e-mail: the column comes from email_addr_bean_rel joined to
     *    email_addresses. Changes in either table (new address, new primary
     *    address, address edit/delete) must refresh the owning record.
     *
     * Returns null (full rebuild fallback) when a related source cannot be
     * checked reliably (query error, related table without date_modified, or
     * the change set grows beyond MAX_INCREMENTAL_CHANGES).
     *
     * @param string $moduleName
     * @param string $tableName Source (owner) table of the module
     * @param string $timestamp
     * @return array|null Unique owner record ids, or null on fallback conditions
     */
    private function collectRelatedChangedIds($moduleName, $tableName, $timestamp)
    {
        $ownerIds = [];

        $bean = BeanFactory::getBean($moduleName);
        if (empty($bean)) {
            return $ownerIds;
        }
        $fieldDefs = $bean->getFieldDefinitions();
        if (!is_array($fieldDefs)) {
            return $ownerIds;
        }

        // 1) Primary e-mail: only for modules whose SELECT includes the
        //    email_addr_bean_rel LEFT JOIN (they have an email1 field).
        if (isset($fieldDefs['email1'])) {
            $moduleQuoted = $this->db->quote($moduleName);
            $timestampQuoted = $this->db->quote($timestamp);
            $emailQueries = [
                "SELECT bean_id AS id FROM email_addr_bean_rel WHERE date_modified >= '{$timestampQuoted}' AND bean_module = '{$moduleQuoted}' AND bean_id <> ''",
                "SELECT eabr.bean_id AS id FROM email_addr_bean_rel eabr JOIN email_addresses ea ON ea.id = eabr.email_address_id WHERE ea.date_modified >= '{$timestampQuoted}' AND eabr.bean_module = '{$moduleQuoted}' AND eabr.bean_id <> ''",
            ];
            foreach ($emailQueries as $sql) {
                $res = $this->db->query($sql);
                if (!$res) {
                    $this->note('Unable to detect changed e-mail addresses for module ' . $moduleName . '.', true);
                    return null;
                }
                while ($row = $this->db->fetchByAssoc($res, false)) {
                    if (!empty($row['id'])) {
                        $ownerIds[$row['id']] = true;
                    }
                }
                $this->freeResult($res);
            }
        }

        // 2) Relate fields: changed related records -> owners pointing to them.
        $targets = $this->relatedModuleTargets($moduleName, $tableName, $fieldDefs);
        if ($targets === null) {
            return null;
        }
        foreach ($targets as $target) {
            $res = $this->db->query("SELECT id FROM {$target['table']} WHERE date_modified >= '" . $this->db->quote($timestamp) . "'");
            if (!$res) {
                $this->note("Unable to detect changed records in related table {$target['table']}.", true);
                return null;
            }
            $targetIds = [];
            while ($row = $this->db->fetchByAssoc($res, false)) {
                if (count($targetIds) >= self::MAX_INCREMENTAL_CHANGES) {
                    $this->note('Too many changed records (' . self::MAX_INCREMENTAL_CHANGES . '+): full rebuild is more efficient.');
                    $this->freeResult($res);
                    return null;
                }
                if (!empty($row['id'])) {
                    $targetIds[$row['id']] = true;
                }
            }
            $this->freeResult($res);

            if (empty($targetIds)) {
                continue;
            }

            foreach (array_chunk(array_keys($targetIds), self::INCREMENTAL_LOOKUP_CHUNK) as $chunk) {
                $sql = "SELECT {$target['idColumn']} AS id FROM {$target['ownerTable']} WHERE {$target['fkColumn']} IN (" . $this->idList($chunk) . ')';
                $res = $this->db->query($sql);
                if (!$res) {
                    $this->note("Unable to detect owner records related to changed records in {$target['table']}.", true);
                    return null;
                }
                while ($row = $this->db->fetchByAssoc($res, false)) {
                    if (count($ownerIds) >= self::MAX_INCREMENTAL_CHANGES) {
                        $this->note('Too many changed records (' . self::MAX_INCREMENTAL_CHANGES . '+): full rebuild is more efficient.');
                        $this->freeResult($res);
                        return null;
                    }
                    if (!empty($row['id'])) {
                        $ownerIds[$row['id']] = true;
                    }
                }
                $this->freeResult($res);
            }
        }

        return array_keys($ownerIds);
    }

    /**
     * Derives the relate targets whose changes can stale the published columns
     * of a module: one entry per distinct (owner table, FK column, target
     * module) triple. Mirrors the relate handling of ExternalReporting
     * (display-only fields sharing their id_name with an FK sibling are
     * skipped, Users fields may carry no module).
     *
     * @param string $moduleName
     * @param string $tableName Source (owner) table of the module
     * @param array $fieldDefs
     * @return array|null List of targets, or null when a target table cannot
     *                    be checked (no date_modified column -> full rebuild)
     */
    private function relatedModuleTargets($moduleName, $tableName, array $fieldDefs)
    {
        $targets = [];
        $seen = [];

        foreach ($fieldDefs as $field) {
            if (($field['type'] ?? null) !== 'relate') {
                continue;
            }
            $fkColumn = $field['id_name'] ?? '';
            if (empty($fkColumn)) {
                continue;
            }

            $targetModule = $field['module'] ?? '';
            if (empty($targetModule)) {
                if (($field['table'] ?? null) === 'users') {
                    $targetModule = 'Users';
                } else {
                    continue;
                }
            }

            // Display-only relate sharing its id_name with an FK sibling relate:
            // the FK field already covers the same target.
            if (($field['rname'] ?? null) !== 'id') {
                $hasFkSibling = false;
                foreach ($fieldDefs as $siblingField) {
                    if (($siblingField['type'] ?? null) === 'relate'
                        && ($siblingField['id_name'] ?? null) === $fkColumn
                        && ($siblingField['rname'] ?? null) === 'id') {
                        $hasFkSibling = true;
                        break;
                    }
                }
                if ($hasFkSibling) {
                    continue;
                }
            }

            // The FK column may live in the base table or in the _cstm table.
            if ($this->columnExists($tableName, $fkColumn)) {
                $ownerTable = $tableName;
                $idColumn = 'id';
            } elseif ($this->columnExists($tableName . '_cstm', $fkColumn)) {
                $ownerTable = $tableName . '_cstm';
                $idColumn = 'id_c';
            } else {
                continue;
            }

            $targetKey = $ownerTable . '|' . $fkColumn . '|' . $targetModule;
            if (isset($seen[$targetKey])) {
                continue;
            }
            $seen[$targetKey] = true;

            $targetBean = BeanFactory::getBean($targetModule);
            $targetTable = $targetBean->table_name ?? '';
            if (empty($targetTable)) {
                $targetTable = strtolower($targetModule);
            }

            if (!$this->columnExists($targetTable, 'date_modified')) {
                $this->note("Related table {$targetTable} (module {$targetModule}) has no date_modified column: full rebuild required.", true);
                return null;
            }

            $targets[] = [
                'table' => $targetTable,
                'ownerTable' => $ownerTable,
                'idColumn' => $idColumn,
                'fkColumn' => $fkColumn,
            ];
        }

        return $targets;
    }

    /**
     * Registers a record id in the changed set, respecting the incremental
     * limit. A known deleted flag is never overwritten by an unknown one.
     *
     * @param array $changed Map id => bool|null deleted flag (by reference)
     * @param string $id
     * @param bool|null $deletedFlag
     * @return bool False when the change set exceeds MAX_INCREMENTAL_CHANGES
     */
    private function registerChanged(array &$changed, $id, $deletedFlag)
    {
        if (isset($changed[$id])) {
            if ($changed[$id] === null && $deletedFlag !== null) {
                $changed[$id] = $deletedFlag;
            }
            return true;
        }
        if (count($changed) >= self::MAX_INCREMENTAL_CHANGES) {
            $this->note('Too many changed records (' . self::MAX_INCREMENTAL_CHANGES . '+): full rebuild is more efficient.');
            return false;
        }
        $changed[$id] = $deletedFlag;
        return true;
    }

    /**
     * Returns the relationship join tables used by a module, mapped to the join
     * key columns that hold ids of that module. Changes in those rows affect
     * the FK columns and the autorelationship tables of the module.
     *
     * @param string $moduleName
     * @return array Map joinTable => [joinKey, ...]
     */
    private function moduleJoinTables($moduleName)
    {
        $joinTables = [];
        $moduleNameQuoted = $this->db->quote($moduleName);
        $res = $this->db->query("SELECT join_table, join_key_lhs, join_key_rhs, lhs_module, rhs_module FROM relationships WHERE join_table <> '' AND (lhs_module = '{$moduleNameQuoted}' OR rhs_module = '{$moduleNameQuoted}')");
        if (!$res) {
            $this->note('Unable to read relationship join tables for module ' . $moduleName . '.', true);
            return $joinTables;
        }
        while ($row = $this->db->fetchByAssoc($res, false)) {
            if (($row['lhs_module'] ?? '') === $moduleName && !empty($row['join_key_lhs'])) {
                $joinTables[$row['join_table']][] = $row['join_key_lhs'];
            }
            if (($row['rhs_module'] ?? '') === $moduleName && !empty($row['join_key_rhs'])) {
                $joinTables[$row['join_table']][] = $row['join_key_rhs'];
            }
        }
        $this->freeResult($res);
        return $joinTables;
    }

    /**
     * Applies the incremental changes to one published object.
     *
     * Main objects are refreshed with REPLACE INTO (they have a unique index on
     * id); autorelationship objects are refreshed with DELETE + INSERT (they can
     * hold several rows per record id). The rows already present in the published
     * table before the write are counted as updated, so the returned statistics
     * distinguish added rows from updated ones.
     *
     * @param array $object
     * @param array $changed Map id => bool deleted flag
     * @param bool $isMain
     * @return array|false ['added' => int, 'updated' => int, 'removed' => int], false on failure
     */
    private function applyChangesToObject(array $object, array $changed, $isMain)
    {
        $objectName = $object['objectName'];
        $ids = array_keys($changed);
        $total = count($ids);
        $added = 0;
        $updated = 0;
        $removed = 0;

        for ($offset = 0; $offset < $total; $offset += self::INCREMENTAL_BATCH_SIZE) {
            $window = array_slice($ids, $offset, self::INCREMENTAL_BATCH_SIZE);
            $alive = [];
            $dead = [];
            foreach ($window as $id) {
                if ($changed[$id]) {
                    $dead[] = $id;
                } else {
                    $alive[] = $id;
                }
            }

            // Autorelationship tables: every window id must be re-materialized,
            // so existing rows are always removed first (no unique key on id).
            $purgeIds = $isMain ? $dead : $window;
            if (!empty($purgeIds)) {
                $sql = "DELETE FROM {$objectName} WHERE id IN (" . $this->idList($purgeIds) . ')';
                if (!$this->queryOk($sql, "Unable to purge rows from {$objectName}")) {
                    return false;
                }
                $removed += count($purgeIds);
            }

            if (!empty($alive)) {
                // Rows that already exist in the published table are updated by
                // REPLACE INTO; the rest are brand new rows.
                if ($isMain) {
                    $existing = $this->db->getOne("SELECT COUNT(*) FROM {$objectName} WHERE id IN (" . $this->idList($alive) . ')');
                    $existing = ($existing === false || $existing === null) ? 0 : (int) $existing;
                } else {
                    $existing = 0;
                }
                $added += count($alive) - $existing;
                $updated += $existing;

                $select = $this->injectIdFilter($object['select'], $alive, $isMain);
                if ($select === null) {
                    $this->note("Unexpected SELECT shape for {$objectName}: unable to inject the id filter.", true);
                    return false;
                }
                $sql = ($isMain ? 'REPLACE INTO' : 'INSERT INTO') . " {$objectName} {$select}";
                if (!$this->queryOk($sql, "Unable to refresh rows in {$objectName}")) {
                    return false;
                }
            }
        }

        $this->info .= '<div class="sda-ok">' . $objectName . ': ' . $this->formatCount($added) . ' row(s) added, ' . $this->formatCount($updated) . ' updated, ' . $this->formatCount($removed) . ' removed</div>';
        return ['added' => $added, 'updated' => $updated, 'removed' => $removed];
    }

    /**
     * Injects an id filter into a SELECT statement built by ExternalReporting.
     *
     * Main objects end with GROUP BY m.id: the filter is appended to the WHERE
     * clause, right before the GROUP BY. Autorelationship objects end with the
     * WHERE clause: the filter is appended at the end.
     *
     * @param string $select
     * @param array $ids
     * @param bool $beforeGroupBy
     * @return string|null null when the expected SQL shape is not found
     */
    private function injectIdFilter($select, array $ids, $beforeGroupBy)
    {
        $filter = 'm.id IN (' . $this->idList($ids) . ')';

        if ($beforeGroupBy) {
            $position = strrpos($select, 'GROUP BY m.id');
            if ($position === false) {
                return null;
            }
            return substr_replace($select, 'AND ' . $filter . ' GROUP BY m.id', $position, strlen('GROUP BY m.id'));
        }

        return rtrim($select) . " AND {$filter} ";
    }

    /**
     * Builds a quoted, comma-separated list of ids for SQL IN clauses.
     *
     * @param array $ids
     * @return string
     */
    private function idList(array $ids)
    {
        $quoted = [];
        foreach ($ids as $id) {
            $quoted[] = "'" . $this->db->quote((string) $id) . "'";
        }
        return implode(',', $quoted);
    }

    /**
     * Performs the full rebuild of all the objects of a module using shadow
     * tables and an atomic swap.
     *
     * @param array $objects
     * @return bool
     */
    private function rebuildFull(array $objects)
    {
        // 1) Defensive cleanup of leftovers from previous runs (deleteOldViews
        //    also drops them at the beginning of each run).
        foreach ($objects as $object) {
            $this->dropObject($object['objectName'] . self::BUILD_SUFFIX);
            $this->dropObject($object['objectName'] . self::OLD_SUFFIX);
        }

        // 2) Build every shadow table: data (CREATE ... AS SELECT) and all the
        //    indexes in a single ALTER TABLE, so data is read only once per object.
        $objectRows = [];
        foreach ($objects as $object) {
            $buildName = $object['objectName'] . self::BUILD_SUFFIX;

            $sql = "CREATE TABLE {$buildName} ENGINE={$this->engine} AS {$object['select']}";
            if (!$this->queryOk($sql, "Unable to build shadow table {$buildName}", true)) {
                $this->dropObject($buildName);
                return false;
            }

            // Row count of the freshly materialized data set. A failed count never
            // aborts the rebuild: the row number is just summary information.
            $rowCount = $this->db->getOne("SELECT COUNT(*) FROM {$buildName}");
            $objectRows[$object['objectName']] = ($rowCount === false || $rowCount === null) ? null : (int) $rowCount;

            $alterParts = [];
            foreach ($object['indexes'] as $index) {
                $alterParts[] = ($index['unique'] ? 'ADD UNIQUE ' : 'ADD INDEX ')
                    . $index['name'] . " ({$index['column']}) USING BTREE";
            }
            if (!empty($alterParts)) {
                $sql = "ALTER TABLE {$buildName} " . implode(', ', $alterParts);
                if (!$this->queryOk($sql, "Unable to build indexes of {$buildName}", true)) {
                    $this->dropObject($buildName);
                    return false;
                }
            }
        }

        // 3) Atomic swap: published -> __old, shadow -> published. RENAME TABLE
        //    is atomic in MariaDB, so consumers always see a complete table.
        foreach ($objects as $object) {
            $buildName = $object['objectName'] . self::BUILD_SUFFIX;
            $oldName = $object['objectName'] . self::OLD_SUFFIX;
            $info = $this->objectInfo($object['objectName']);

            if ($info !== null && ($info['table_type'] ?? '') === 'VIEW') {
                // A stale view holds the published name (module switched from view
                // to table mode): drop it and rename the shadow table.
                if (!$this->queryOk("DROP VIEW {$object['objectName']}", "Unable to drop stale view {$object['objectName']}", true)) {
                    return false;
                }
                $sql = "RENAME TABLE {$buildName} TO {$object['objectName']}";
            } elseif ($info !== null) {
                $sql = "RENAME TABLE {$object['objectName']} TO {$oldName}, {$buildName} TO {$object['objectName']}";
            } else {
                $sql = "RENAME TABLE {$buildName} TO {$object['objectName']}";
            }

            if (!$this->queryOk($sql, "Unable to swap {$buildName} into {$object['objectName']}", true)) {
                return false;
            }
        }

        // 4) Drop the replaced tables.
        foreach ($objects as $object) {
            $this->dropObject($object['objectName'] . self::OLD_SUFFIX);
        }

        // 5) Report the number of rows published per object.
        foreach ($objectRows as $objectName => $rows) {
            $this->info .= '<div class="sda-ok">' . $objectName . ': ' . $this->formatCount($rows) . ' rows published</div>';
        }

        $published = 0;
        foreach ($objectRows as $rows) {
            if (is_int($rows)) {
                $published += $rows;
            }
        }

        return [
            'mode' => 'full',
            'objects' => $objectRows,
            'published' => $published,
        ];
    }

    /**
     * Checks whether the source table has a date_modified column.
     *
     * @param string $tableName
     * @return bool
     */
    private function sourceTableHasDateModified($tableName)
    {
        return $this->columnExists($tableName, 'date_modified');
    }

    /**
     * Checks whether a table has a given column (cached for the whole run:
     * the schema does not change during a rebuild).
     *
     * @param string $tableName
     * @param string $columnName
     * @return bool
     */
    private function columnExists($tableName, $columnName)
    {
        $cacheKey = $tableName . '.' . $columnName;
        if (!array_key_exists($cacheKey, $this->columnCache)) {
            $count = $this->db->getOne("SELECT count(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '" . $this->db->quote($tableName) . "' AND column_name = '" . $this->db->quote($columnName) . "'");
            $this->columnCache[$cacheKey] = !empty($count) && (int) $count > 0;
        }
        return $this->columnCache[$cacheKey];
    }

    /**
     * Returns type and engine of a database object, or null when it does not exist.
     *
     * @param string $objectName
     * @return array|null ['table_type' => string, 'engine' => string]
     */
    private function objectInfo($objectName)
    {
        $row = $this->db->fetchOne("SELECT table_type, engine FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . $this->db->quote($objectName) . "'");
        return empty($row) ? null : $row;
    }

    /**
     * Drops a table or view, whichever it is.
     *
     * @param string $objectName
     * @return bool
     */
    private function dropObject($objectName)
    {
        $info = $this->objectInfo($objectName);
        if ($info === null) {
            return true;
        }
        $kind = ($info['table_type'] ?? '') === 'VIEW' ? 'VIEW' : 'TABLE';
        return $this->queryOk("DROP {$kind} IF EXISTS {$objectName}", "Unable to drop {$objectName}");
    }

    /**
     * Overrides the session buffers used while building tables. Values are
     * restored afterwards (restoreSessionBuffers) because the connection may be
     * persistent and shared with other requests.
     *
     * @return void
     */
    private function setSessionBuffers()
    {
        $this->originalBuffers = [];
        foreach (self::SESSION_BUFFERS as $variable => $value) {
            $current = $this->db->getOne("SELECT @@SESSION.{$variable}");
            if ($current === false || $current === null || $current === '') {
                // Variable not available in this server: skip it.
                continue;
            }
            if ((string) $current === $value) {
                continue;
            }
            if ($this->db->query("SET SESSION {$variable} = " . (int) $value)) {
                $this->originalBuffers[$variable] = (int) $current;
            }
        }
    }

    /**
     * Restores the original session buffer values.
     *
     * @return void
     */
    private function restoreSessionBuffers()
    {
        foreach ($this->originalBuffers as $variable => $value) {
            $this->db->query("SET SESSION {$variable} = " . (int) $value);
        }
        $this->originalBuffers = [];
    }

    /**
     * Runs a query capturing errors as debug output. Errors are always logged;
     * they become FATAL markers (collected by SinergiaDARebuild) only when they
     * prevent the module from being published.
     *
     * @param string $sql
     * @param string $errorContext
     * @param bool $fatal True to append a FATAL marker on failure
     * @return bool
     */
    private function queryOk($sql, $errorContext, $fatal = false)
    {
        $ok = (bool) $this->db->query($sql);
        if ($ok) {
            return true;
        }

        $lastError = (string) $this->db->last_error;
        $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Error has occurred: [{$lastError}] running Query: [{$sql}] (context: {$errorContext})");
        $this->info .= '<div class="sda-error">' . $errorContext . ':</div><div class="sda-query error">' . $sql . '</div><div>(' . $lastError . ')</div>';
        if ($fatal) {
            $this->info .= '<span class="sda-fatal">[FATAL: ' . $errorContext . ']</span>';
        }
        return false;
    }

    /**
     * Adds an informational message to the debug output and log.
     *
     * @param string $message
     * @param bool $error True to log as error, false as info
     * @return void
     */
    private function note($message, $error = false)
    {
        $this->info .= '<div class="' . ($error ? 'sda-error' : 'sda-detail') . '">' . $message . '</div>';
        if ($error) {
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ': ' . $message);
        } else {
            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ': ' . $message);
        }
    }

    /**
     * Formats a row count for the debug output and the summary, using thousands
     * separators. Missing counts are reported as 'n/a' instead of failing.
     *
     * @param int|null|false $count
     * @return string
     */
    private function formatCount($count)
    {
        if ($count === null || $count === false) {
            return 'n/a';
        }
        return number_format((int) $count, 0, ',', '.');
    }

    /**
     * Frees a result set when the driver supports it.
     *
     * @param mixed $res
     * @return void
     */
    private function freeResult($res)
    {
        if (is_object($res) && method_exists($res, 'free')) {
            $res->free();
        }
    }

    /**
     * Truncates a string from the middle when it exceeds a maximum length,
     * mirroring ExternalReporting::truncateStringMiddle() so object names are
     * always identical to the ones created by ExternalReporting.
     *
     * @param string $string
     * @param int $maxLength
     * @return string
     */
    private static function truncateMiddle($string, $maxLength = 64)
    {
        if (strlen($string) <= $maxLength) {
            return $string;
        }

        $originalLength = strlen($string);
        $charsRemoved = $originalLength - $maxLength;
        $replacement = '_' . $charsRemoved . '_';
        $replacementLen = strlen($replacement);
        $contentLength = $maxLength - $replacementLen;

        if ($contentLength < 0) {
            return substr($string, 0, $maxLength - 1) . '_';
        }

        $halfLen = floor($contentLength / 2);
        $start = substr($string, 0, $halfLen);
        $end = substr($string, $originalLength - ($contentLength - $halfLen));
        $truncated = $start . $replacement . $end;

        if (strlen($truncated) > $maxLength) {
            return substr($truncated, 0, $maxLength);
        }

        return $truncated;
    }
}
