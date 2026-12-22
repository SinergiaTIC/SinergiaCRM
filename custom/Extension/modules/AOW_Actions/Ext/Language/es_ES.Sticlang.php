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

// Fluos de trabajo: acciones propias de SinergiaCRM
// Las etiquetas internas de las acciones deben definirse con el mismo nombre que la clase de cada acción
$mod_strings['LBL_SENDMESSAGE'] = 'Enviar mensaje';
$mod_strings['LBL_SENDTOSIGN'] = 'Enviar a firma';
$mod_strings['LBL_PORTALACTIONS'] = 'Acciones del portal';

// Signatures 
$mod_strings['LBL_SENDTOSIGN_SIGNATURE'] = 'Proceso de firma';
$mod_strings['LBL_SENDTOSIGN_ACTION_TYPE'] = 'Tipo de acción';
$mod_strings['LBL_SENDTOSIGN_ADD_ONLY'] = 'Añadir al proceso de firma';
$mod_strings['LBL_SENDTOSIGN_ADD_AND_EMAIL'] = 'Añadir al proceso de firma y enviar correo';

// Authentication portal
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TYPE'] = 'Acción';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TARGET_APP'] = 'Aplicación de destino para la redirección';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_GENERIC_APP'] = 'Genérica (sin aplicación específica)';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_INVITATION'] = 'Enviar invitación';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_RESET'] = 'Enviar solicitud de restablecimiento de contraseña';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_MODULES_HELP'] = 'Esta acción solo se aplica a flujos de trabajo que actúen sobre los módulos Personas y Organizaciones.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Predeterminada (de la Configuración del portal)';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TYPE_HELP'] = '<i>Enviar invitación:</i> Envía un correo de bienvenida con la URL del portal, el nombre de usuario y un enlace para establecer la contraseña, válido durante 24 horas. La plantilla del correo se puede personalizar en <i>Administración > Configuración del portal > Plantillas de correo > Credenciales del portal (Personas/Organizaciones)</i>.<br><br><b>Enviar solicitud de restablecimiento de contraseña:</b> Envía un enlace para establecer la contraseña, válido durante 1 hora. La plantilla del correo se puede personalizar en <i>Administración > Configuración del portal > Plantillas de correo > Restablecimiento de contraseña</i>.<br><br>En ambos casos, el nombre de usuario del portal se establece automáticamente, si está vacío, a partir del correo electrónico y el acceso al portal se habilita automáticamente.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TARGET_APP_HELP'] = 'Después de establecer la contraseña, la cuenta es redirigida a la aplicación externa seleccionada mediante el flujo de código de autorización OAuth2.<br><br>Para añadir una nueva aplicación, vaya a <i>Administración > Clientes OAuth2 > Nuevo cliente del portal (código de autorización)</i> y rellene los campos <i>Nombre</i> y <i>URL de redirección</i>. Tras guardar, la aplicación aparecerá en este desplegable.<br><br>Elija <i>Genérica (sin aplicación específica)</i> para omitir la redirección y mostrar la página de acceso del portal.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_INDIVIDUAL_HELP'] = 'Marcado (recomendado): un correo por registro, de modo que cada destinatario solo ve su propia dirección. Sin marcar: un único correo en el que todos los destinatarios ven las direcciones del resto en el campo "Para".';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_HELP'] = 'Por defecto usa la plantilla seleccionada en la Configuración del portal para el tipo de acción seleccionado. Elija cualquier otra plantilla si desea sobrescribirla en este flujo. Variables disponibles en la plantilla:<ul><li>Cualquier campo del módulo base (Personas / Organizaciones), incluidos los campos personalizados creados en Estudio. Por ejemplo: $contact_first_name, $account_name</li><li><b>$portal_app_name</b>: nombre de la aplicación de destino (si no la hay, usa el título del portal)</li><li><b>$portal_address</b>: URL del portal/aplicación</li><li><b>$portal_reset_link</b>: enlace para establecer o restablecer la contraseña</li><li><b>$portal_title</b>: título del portal</li></ul>';
