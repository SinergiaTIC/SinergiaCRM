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

require_once('modules/DHA_PlantillasDocumentos/DHA_DocumentTemplatesCalculatedFields_base.php');

/**
 * Mail Merge Reports calculated fields for stic_Assessments_Scores.
 *
 * Exposes the questions/answers of the Advanced Web Forms response linked to
 * the record (response_id) as merge variables ready to use in the document
 * templates. The answers are read from the analytical records of the
 * stic_AWF_Response_Details module (one row per answered question, in
 * question_sort_order order), so no form data is duplicated in the score
 * record itself:
 *
 *  - cf_perfil_nom / cf_perfil_expedient / cf_perfil_data_incorporacio /
 *    cf_perfil_data_elaboracio / cf_perfil_experta: header data captured by
 *    the form (available in every score record of the submission).
 *  - cf_perfil_respuestas: formatted multi-line text with the questions and
 *    answers ("Sección · Pregunta: Respuesta").
 *
 * Template variables are prefixed with "cf_": [a.cf_perfil_respuestas] for the
 * main record and [a_subN.cf_preguntas] inside the sub-block of the
 * self-relationship link (children_link) for the partial scores.
 */
class stic_Assessments_Scores_DocumentTemplatesCalculatedFields extends DHA_DocumentTemplatesCalculatedFields
{
    /** Field names of the form header (first data block) exposed as merge variables */
    private const HEADER_FIELDS = [
        'nom' => 'perfil_nom',
        'expedient' => 'perfil_expedient',
        'data_incorporacio_taller' => 'perfil_data_incorporacio',
        'data_elaboracio' => 'perfil_data_elaboracio',
        'experta' => 'perfil_experta',
    ];

    /**
     * System/FK fields of the score blocks that must not be listed as
     * questions (the old JSON logic skipped them by their "relate" type).
     */
    private const STRUCTURAL_FIELDS = [
        'response_id',
        'response_name',
        'parent_id',
        'parent_name',
        'stic_assessments_stic_assessments_scoresstic_assessments_ida',
        'stic_assessments_stic_assessments_scores_name',
    ];

    /** Tolerance used to compare the partial score of a record with the sum of a section scores */
    private const SCORE_TOLERANCE = 0.005;

    /**
     * Defines the calculated fields offered to the template variable selector.
     * @return void
     */
    protected function SetCalcFieldsDefs()
    {
        $this->CalcFieldsDefs['perfil_respuestas'] = array(
            'name' => 'perfil_respuestas',
            'vname' => 'Perfil de competències: preguntas y respuestas del formulario',
            'type' => 'text',
            'help' => 'Preguntas y respuestas de la respuesta del formulario vinculada, formateadas como lista ("Sección · Pregunta: Respuesta").',
        );
        foreach (self::HEADER_FIELDS as $variable) {
            $this->CalcFieldsDefs[$variable] = array(
                'name' => $variable,
                'vname' => 'Perfil de competències: ' . $variable,
                'type' => 'varchar',
                'help' => 'Dato de cabecera del formulario (vació si el envío no lo incluye).',
            );
        }
    }

    /**
     * Computes the calculated fields from the response details linked to the record.
     * @return void
     */
    public function CalcFields()
    {
        // The base CalcFields() needs the Generate_Document instance (currency,
        // dates); it is always present in the real merge flow
        if ($this->Generate_Document_Instance !== null) {
            parent::CalcFields();
        }

        $qa = $this->getQuestionsAndAnswers();

        // Multi-line formatted questions and answers ("Sección · Pregunta: Respuesta")
        $lines = [];
        foreach ($qa as $row) {
            $prefix = ($row['section'] !== '') ? $row['section'] . ' · ' : '';
            $lines[] = '• ' . $prefix . $row['question'] . ': ' . $row['answer'];
        }
        $this->SetCalcValue('perfil_respuestas', implode("\n", $lines));

        // Header data captured by the form
        $header = $this->getHeaderData();
        foreach (self::HEADER_FIELDS as $fieldName => $variable) {
            $this->SetCalcValue($variable, $header[$fieldName] ?? '');
        }
    }

    /**
     * Enables the conversion of new lines in merged values into line breaks
     * in the generated Word documents.
     * @return void
     */
    public function BeforeMergeBlock()
    {
        $tbs = $this->Generate_Document_Instance->TBS ?? null;
        if ($tbs !== null) {
            $tbs->OtbsConvBr = '<w:br/>';
        }

        // Expose the questions/answers of each partial score as a nested array
        // ([a_sub1_sub1...] sub-block of the children_link sub-block), so the
        // template can render a colored table row per question.
        $datos = &$this->Generate_Document_Instance->datos;
        if (!is_array($datos)) {
            return;
        }

        // Partial scores of the same submission share the same response, so
        // the details and the sections claimed by previous children are cached
        // per response id.
        $detailsCache = [];
        $claimedSections = [];

        foreach ($datos as &$row) {
            if (!is_array($row) || empty($row['children_link']) || !is_array($row['children_link'])) {
                continue;
            }
            foreach ($row['children_link'] as &$child) {
                if (!is_array($child) || empty($child['id'])) {
                    continue;
                }
                $childData = $this->getPartialChildData($child['id'], $detailsCache, $claimedSections);
                if ($childData === null) {
                    continue;
                }
                $child['cf_preguntas'] = $childData['preguntas'];
                // Pre-formatted partial score line (empty when the form items have no scores)
                $child['cf_puntuacio_parcial'] = $childData['has_scores']
                    ? 'Puntuació parcial: ' . (($childData['total'] == (int)$childData['total']) ? (string)(int)$childData['total'] : (string)round($childData['total'], 2))
                    : '';
            }
        }
    }

    /**
     * Builds the partial questions/score data of a child score record from the
     * details of the response it belongs to.
     *
     * Partial scores of one submission link to the SAME response as the main
     * record, so the child is matched with its own section: the first section
     * (in form order) whose answered scores add up to the score stored in the
     * child record (score_value) and that has not been claimed by a previous
     * child. Children without a matching section (e.g. manually created
     * records) get an empty question list.
     *
     * @param string $childId Id of the child score record
     * @param array $detailsCache Per-response cache of detail rows [responseId => rows]
     * @param array $claimedSections Sections already matched by a previous child [responseId => [section => true]]
     * @return ?array{preguntas: array[], total: float, has_scores: bool} Null when the child has no response details
     */
    private function getPartialChildData(string $childId, array &$detailsCache, array &$claimedSections): ?array
    {
        $childBean = BeanFactory::getBean('stic_Assessments_Scores', $childId);
        if (!$childBean || empty($childBean->id) || !empty($childBean->deleted)) {
            return null;
        }
        $responseId = (string)($childBean->response_id ?? '');
        if ($responseId === '') {
            return null;
        }

        $details = $this->getResponseDetails($responseId, $detailsCache);
        if (empty($details)) {
            return null;
        }
        $sections = $this->groupDetailsBySection($details);

        // Score of the child record (formatted values may use the decimal comma)
        $childScore = (float)str_replace(',', '.', (string)($childBean->score_value ?? ''));
        $claimed = $claimedSections[$responseId] ?? [];

        foreach ($sections as $sectionName => $sectionDetails) {
            if (isset($claimed[$sectionName])) {
                continue;
            }
            $total = 0.0;
            $hasScores = false;
            foreach ($sectionDetails as $detail) {
                if ($detail['answer_integer'] === null) {
                    continue;
                }
                $total += (float)$detail['answer_integer'];
                $hasScores = true;
            }
            if (!$hasScores || abs($total - $childScore) > self::SCORE_TOLERANCE) {
                continue;
            }

            $claimed[$sectionName] = true;
            $claimedSections[$responseId] = $claimed;

            $preguntas = [];
            foreach ($sectionDetails as $detail) {
                $answer = ($detail['answer_text'] !== '') ? $detail['answer_text'] : $detail['answer_value'];
                if ($answer === '') {
                    continue; // Unanswered items
                }
                $score = $detail['answer_integer'];
                $hasScore = ($score !== null);
                $preguntas[] = [
                    'pregunta' => rtrim(trim((string)$detail['question_label']), " :\t"),
                    'respuesta' => (string)$answer . ($hasScore ? ' (puntuació: ' . $score . ')' : ''),
                    'puntuacio' => $hasScore ? (string)$score : '',
                ];
            }

            return ['preguntas' => $preguntas, 'total' => $total, 'has_scores' => $hasScores];
        }

        // No section matches this child: empty data so the template block is empty
        return ['preguntas' => [], 'total' => 0.0, 'has_scores' => false];
    }

    /**
     * Loads the analytical details of a form response (stic_AWF_Response_Details),
     * ordered as the questions appear in the form. Results are cached per
     * response id so partial scores of the same submission query it only once.
     * @param string $responseId Id of the stic_AWF_Responses record
     * @param array $detailsCache Per-response cache [responseId => rows]
     * @return array[] List of rows: question_key, question_section, question_label,
     *                 answer_value, answer_text, answer_integer
     */
    private function getResponseDetails(string $responseId, array &$detailsCache): array
    {
        if (isset($detailsCache[$responseId])) {
            return $detailsCache[$responseId];
        }

        $db = DBManagerFactory::getInstance();
        $quotedId = $db->quote($responseId);
        $sql = "SELECT question_key, question_section, question_label, answer_value, answer_text, answer_integer
                FROM stic_awf_response_details
                WHERE stic_awf_responses_id_c = '{$quotedId}' AND deleted = 0
                ORDER BY question_sort_order ASC";
        $result = $db->query($sql);

        $rows = [];
        while ($row = $db->fetchByAssoc($result)) {
            $rows[] = [
                'question_key' => (string)($row['question_key'] ?? ''),
                'question_section' => (string)($row['question_section'] ?? ''),
                'question_label' => (string)($row['question_label'] ?? ''),
                'answer_value' => (string)($row['answer_value'] ?? ''),
                'answer_text' => (string)($row['answer_text'] ?? ''),
                'answer_integer' => ($row['answer_integer'] === null || $row['answer_integer'] === '') ? null : (int)$row['answer_integer'],
            ];
        }

        $detailsCache[$responseId] = $rows;
        return $rows;
    }

    /**
     * Groups detail rows by section (data block of the form), preserving the
     * order in which the sections appear in the form (question_sort_order).
     * @param array[] $details Detail rows as returned by getResponseDetails()
     * @return array[] Section name => list of detail rows (structural fields removed)
     */
    private function groupDetailsBySection(array $details): array
    {
        $sections = [];
        foreach ($details as $detail) {
            if (in_array($this->getFieldKeySuffix($detail['question_key']), self::STRUCTURAL_FIELDS, true)) {
                continue;
            }
            $sections[$detail['question_section']][] = $detail;
        }
        return $sections;
    }

    /**
     * Extracts the field name from a question key ("Block.field" or
     * "_detached.Block.field"): the part after the last dot.
     * @param string $questionKey The question key
     * @return string The field name
     */
    private function getFieldKeySuffix(string $questionKey): string
    {
        $dotIndex = strrpos($questionKey, '.');
        return ($dotIndex === false) ? $questionKey : substr($questionKey, $dotIndex + 1);
    }

    /**
     * Extracts the questions/answers rows from the response details linked to
     * the record: one row per field with a value, including the section (block)
     * it belongs to.
     * @return array[] List of rows: ['section', 'question', 'answer']
     */
    private function getQuestionsAndAnswers(): array
    {
        $detailsCache = [];
        $details = $this->getResponseDetails((string)($this->bean->response_id ?? ''), $detailsCache);

        $rows = [];
        foreach ($details as $detail) {
            if (in_array($this->getFieldKeySuffix($detail['question_key']), self::STRUCTURAL_FIELDS, true)) {
                continue; // System/FK fields
            }
            // Prefer the readable text of the answer (e.g. option labels) over the stored value
            $answer = ($detail['answer_text'] !== '') ? $detail['answer_text'] : $detail['answer_value'];
            if ($answer === '') {
                continue; // Skip unanswered items
            }
            $rows[] = [
                'section' => $detail['question_section'],
                'question' => rtrim(trim($detail['question_label']), " :\t"),
                'answer' => $answer,
            ];
        }

        if (!empty($rows)) {
            return $rows;
        }

        // Fallback for manually created records: use the name and description
        if (!empty($this->bean->name) || !empty($this->bean->description)) {
            $rows[] = [
                'section' => (string)($this->bean->name ?? ''),
                'question' => 'Descripción',
                'answer' => (string)($this->bean->description ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Gets the header data of the form (first data block of the submission),
     * found in the response details by the form field name at the end of the
     * question key.
     * @return array Header data indexed by form field name (nom, expedient, ...)
     */
    private function getHeaderData(): array
    {
        $detailsCache = [];
        $details = $this->getResponseDetails((string)($this->bean->response_id ?? ''), $detailsCache);

        // Find the header fields: the first detail (in form order) whose
        // question key ends with the form field name provides the value
        $header = [];
        foreach ($details as $detail) {
            if (in_array($this->getFieldKeySuffix($detail['question_key']), self::STRUCTURAL_FIELDS, true)) {
                continue;
            }
            foreach (self::HEADER_FIELDS as $fieldName => $variable) {
                if (isset($header[$fieldName]) && $header[$fieldName] !== '') {
                    continue;
                }
                if ($this->getFieldKeySuffix($detail['question_key']) === $fieldName) {
                    $header[$fieldName] = ($detail['answer_text'] !== '') ? $detail['answer_text'] : $detail['answer_value'];
                }
            }
        }

        return $header;
    }
}
