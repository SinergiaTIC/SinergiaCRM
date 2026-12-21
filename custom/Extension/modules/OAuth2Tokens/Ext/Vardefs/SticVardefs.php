<?php
if (!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by
 * the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU Affero General Public License for more
 * details.
 *
 * You should have received a copy of the GNU Affero General Public License along
 * with this program; if not, see http://www.gnu.org/licenses or write to the
 * Free Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA
 * 02110-1301 USA.
 *
 * You can contact SinergiaTIC Association at email address info@sinergiacrm.org.
 *
 * Portal authentication: index on date_entered to serve the portal token
 * retention purge. Indexes on access_token / refresh_token are deliberately
 * NOT declared: both columns are varchar(4000), so InnoDB only builds
 * truncated prefix indexes for them and SticRefresh ended up dropping and
 * re-adding those indexes on every rebuild. Upgraded instances drop them via
 * SticUpdates/Migrations/20261221_feature_portalAuthentication_DropOauth2TokensIndexes.sql.
 */
$dictionary["OAuth2Tokens"]["indices"][] = array(
    "name" => "idx_oauth2tokens_date_entered",
    "type" => "index",
    "fields" => array("date_entered"),
);
