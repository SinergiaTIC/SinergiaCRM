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

// Accions personalitzades dels fluxos de treball
// Les etiquetes internes de les accions s'han de definir amb el mateix nom que la classe de cada acció
$mod_strings['LBL_SENDMESSAGE'] = 'Envia un missatge';
$mod_strings['LBL_SENDTOSIGN'] = 'Envia a firmar';
$mod_strings['LBL_PORTALACTIONS'] = 'Accions del portal';

// Signatures 
$mod_strings['LBL_SENDTOSIGN_SIGNATURE'] = 'Procés de firma';
$mod_strings['LBL_SENDTOSIGN_ACTION_TYPE'] = "Tipus d'acció";
$mod_strings['LBL_SENDTOSIGN_ADD_ONLY'] = 'Afegeix al procés de firma';
$mod_strings['LBL_SENDTOSIGN_ADD_AND_EMAIL'] = 'Afegeix al procés de firma i envia un correu';

// Authentication portal
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TYPE'] = 'Acció';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TARGET_APP'] = 'Aplicació de destinació per a la redirecció';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_GENERIC_APP'] = 'Genèrica (sense aplicació específica)';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_INVITATION'] = 'Envia una invitació';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_RESET'] = 'Envia una sol·licitud de restabliment de contrasenya';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_MODULES_HELP'] = "Aquesta acció només s'aplica a fluxos de treball que actuïn sobre els mòduls Persones i Organitzacions.";
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Predeterminada (de la Configuració del portal)';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TYPE_HELP'] = "<i>Envia una invitació:</i> Envia un correu de benvinguda amb la URL del portal, el nom d'usuari i un enllaç per establir la contrasenya, vàlid durant 24 hores. La plantilla del correu es pot personalitzar a <i>Administració > Configuració del portal > Plantilles de correu > Credencials del portal (Persones/Organitzacions)</i>.<br><br><b>Envia una sol·licitud de restabliment de contrasenya:</b> Envia un enllaç per establir la contrasenya, vàlid durant 1 hora. La plantilla del correu es pot personalitzar a <i>Administració > Configuració del portal > Plantilles de correu > Restabliment de contrasenya</i>.<br><br>En tots dos casos, el nom d'usuari del portal s'estableix automàticament, si és buit, a partir del correu electrònic, i l'accés al portal s'habilita automàticament.";
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TARGET_APP_HELP'] = "Després d'establir la contrasenya, el compte és redirigit a l'aplicació externa seleccionada mitjançant el flux de codi d'autorització OAuth2.<br><br>Per afegir una aplicació nova, aneu a <i>Administració > Clients OAuth2 > Nou client del portal (codi d'autorització)</i> i ompliu els camps <i>Nom</i> i <i>URL de redirecció</i>. En desar, l'aplicació apareixerà en aquest desplegable.<br><br>Trieu <i>Genèrica (sense aplicació específica)</i> per ometre la redirecció i mostrar la pàgina d'accés del portal.";
$mod_strings['LBL_STIC_PORTAL_ACTIONS_INDIVIDUAL_HELP'] = 'Marcat (recomanat): un correu per registre, de manera que cada destinatari només veu la seva pròpia adreça. Sense marcar: un únic correu en què tots els destinataris veuen les adreces de la resta al camp "Per a".';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_HELP'] = "Per defecte fa servir la plantilla seleccionada a la Configuració del portal per al tipus d'acció seleccionat. Trieu qualsevol altra plantilla si voleu sobreescriure-la en aquest flux. Variables disponibles a la plantilla:<ul><li>Qualsevol camp del mòdul base (Persones / Organitzacions), inclosos els camps personalitzats creats a l'Estudi. Per exemple: \$contact_first_name, \$account_name</li><li><b>\$portal_app_name</b>: nom de l'aplicació de destinació (si no n'hi ha, es fa servir el títol del portal)</li><li><b>\$portal_address</b>: URL del portal/aplicació</li><li><b>\$portal_reset_link</b>: enllaç per establir o restablir la contrasenya</li><li><b>\$portal_title</b>: títol del portal</li></ul>";
