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

// Sección de administración de SinergiaCRM
$mod_strings['LBL_SINERGIACRM_TAB_TITLE'] = 'SinergiaCRM';
$mod_strings['LBL_SINERGIACRM_TAB_DESCRIPTION'] = 'Opcións de administración de SinergiaCRM';

// Elementos de la sección de administración (títulos y descripciones cortas)
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_LINK_TITLE'] = 'Accións de validación';
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_DESCRIPTION'] = 'Xestiona as accións de validación e permite vinculalas ás tarefas programadas.';

$mod_strings['LBL_STIC_VALIDATION_RESULTS_LINK_TITLE'] = 'Resultados da validación';
$mod_strings['LBL_STIC_VALIDATION_RESULTS_DESCRIPTION'] = 'Xestiona e revisa os resultados das accións de validación.';

$mod_strings['LBL_STIC_CUSTOM_VIEWS_LINK_TITLE'] = 'Vistas personalizadas';
$mod_strings['LBL_STIC_CUSTOM_VIEWS_DESCRIPTION'] = 'Personalización condicional das vistas dos módulos.';

$mod_strings['LBL_STIC_MESSAGES_QUEUE_LINK_TITLE'] = 'Cola de mensaxes de teléfono';
$mod_strings['LBL_STIC_MESSAGES_QUEUE_DESCRIPTION'] = 'Xestión da cola de mensaxes de teléfono (SMS)';

$mod_strings['LBL_STIC_SETTINGS_LINK_TITLE'] = 'Configuración';
$mod_strings['LBL_STIC_SETTINGS_DESCRIPTION'] = 'Opcións de configuración de SinergiaCRM.';

$mod_strings['LBL_STIC_TEST_DATA_LINK_TITLE'] = 'Datos de proba';
$mod_strings['LBL_STIC_TEST_DATA_DESCRIPTION'] = 'Cargar ou eliminar datos de proba.';

$mod_strings['LBL_STIC_SINERGIADA_LINK_TITLE'] = 'Sinergia Data Analytics';
$mod_strings['LBL_STIC_SINERGIADA_DESCRIPTION'] = 'Reconstrúe a integración con Sinergia Data Analytics.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_ERROR'] = 'Excedeuse o límite de usuarios non administradores en SinerxiaDA. Máximo permitido: <b>__max_users__</b>. Valor actual: <b>__enabled_users__</b>. Desactive os usuarios de máis e inténteo de novo.';

$mod_strings['LBL_STIC_MAIN_MENU_LINK_TITLE'] = 'Menú principal';
$mod_strings['LBL_STIC_MAIN_MENU_DESCRIPTION'] = 'Configuración da estrutura e do contido do menú';

// Datos de prueba
$mod_strings['LBL_STIC_TEST_DATA_NOTICE'] = '<strong>Importante:</strong> Os rexistros de proba cargados nos diferentes módulos non deben usarse para almacenar datos reais, xa que poden ser eliminados no futuro.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_LINK_TITLE'] = 'Cargar o conxunto de datos de proba';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_DESCRIPTION'] = 'Cargar un conxunto de datos de proba para facilitar a aprendizaxe do uso de SinergiaCRM. Estes datos poderán ser eliminados a vontade en cualquera momento posterior.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_SUCCESS'] = 'Insertáronse os datos de proba correctamente.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_ERROR'] = 'Producíronse erros ao insertar os datos de proba. Revise o <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_insertSticData">log</a>.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_LINK_TITLE'] = 'Eliminar o conxunto de datos de proba';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_DESCRIPTION'] = 'Eliminar o conxunto de datos de proba previamente cargado.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_SUCCESS'] = 'Elimináronse os datos de proba correctamente.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_ERROR'] = 'Producíronse erros ao eliminar os datos de proba. Revise o <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_removeSticData">log</a>.';

// SinergiaDA
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_LINK_TITLE'] = 'Reconstruir agora';
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_DESCRIPTION'] = 'Reconstrúe e repara as vistas e os elementos necesarios para a integración con Sinergia Data Analytics. Engade novos campos se os hai.';
$mod_strings['LBL_STIC_RUN_SDA_DEBUG_CHECK_LABEL'] = 'Activar modo de depuración';
$mod_strings['LBL_STIC_GO_TO_SDA_LINK_TITLE'] = 'Ir a Sinergia Data Analytics';
$mod_strings['LBL_STIC_GO_TO_SDA_DESCRIPTION'] = 'Abre a instancia de SinergiaDA nunha nova pestana.';
$mod_strings['LBL_STIC_RUN_SDA_SUCCESS_MSG'] = 'A reconstrución de Sinergia Data Analytics completouse con éxito.';
$mod_strings['LBL_STIC_RUN_SDA_ERROR_MSG'] = 'Durante a reconstrución de Sinergia Data Analytics atopáronse os seguintes erros. Contacte co soporte técnico de SinergiaTIC se o considera necesario.';

// Menú principal avanzado
$mod_strings['LBL_STIC_MENU_CONFIGURE_TITLE'] = 'Configuración do menú principal';
$mod_strings['LBL_STIC_MENU_ENABLED_NOT_INCLUDED'] = 'Módulos habilitados non incluídos no menú';
$mod_strings['LBL_STIC_MENU_ENABLED_INCLUDED'] = 'Configuración do menú';
$mod_strings['LBL_STIC_MENU_SAVE'] = 'Gardar e aplicar';
$mod_strings['LBL_STIC_MENU_RESTORE'] = 'Restaurar';
$mod_strings['LBL_STIC_MENU_RESTORE_CONFIRM'] = 'Restaurar o menú predeterminado de SinergiaCRM?';
$mod_strings['LBL_STIC_MENU_INFO'] = 'O menú principal contén dous tipos de elementos: por unha banda, accesos directos aos distintos módulos de SinergiaCRM e, por outra, nodos de soporte que permiten agrupar módulos, enlazar a outras webs, etc. Estes últimos identifícanse mediante unha marca de cores na esquina inferior dereita. Para incluír un módulo no menú principal debe estar <a href="index.php?module=Administration&action=ConfigureTabs" target="_blank">habilitado</a>. Se xa o está, pode arrastralo desde a zona de módulos non incluídos (dereita) cara o nodo do menú onde desexe que apareza (esquerda). Para reorganizar o menú, arrastra calquera elemento ata a posición desexada. Co botón dereito do rato pódese mostrar o menú contextual asociado a cada nodo, que permitirá crear novos nodos (que no caso dos nodos de soporte poden apuntar a calquera URL), duplicalos, cambiar o seu nome (só no caso de nodos de apoio) ou eliminalos. A modificación dos nomes dos módulos debe facerse en <a href="index.php?action=wizard&module=Studio&wizard=StudioWizard&option=RenameTabs">Renomear pestanas</a>.';
$mod_strings['LBL_STIC_MENU_ICONS'] = 'Amosar iconas de módulos';
$mod_strings['LBL_STIC_MENU_ALL'] = 'Amosar opción TODO';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE'] = 'Crear';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE_DEFAULT'] = 'Novo nodo';
$mod_strings['LBL_STIC_MENU_COMMAND_RENAME'] = 'Renomear';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL'] = 'Editar o URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT'] = 'Escriba o URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT_VALIDATE'] = 'Escriba un URL válido';
$mod_strings['LBL_STIC_MENU_COMMAND_REMOVE'] = 'Eliminar';
$mod_strings['LBL_STIC_MENU_COMMAND_DUPLICATE'] = 'Duplicar';
$mod_strings['LBL_STIC_MENU_COMMAND_NEW_MAIN_NODE'] = 'Novo nodo principal';
$mod_strings['LBL_STIC_MENU_COMMAND_EXPAND'] = 'Expandir árbore';
$mod_strings['LBL_STIC_MENU_COMMAND_COLLAPSE'] = 'Contraer árbore';

// Cadenas de SuiteCRM modificadas
$mod_strings['LBL_CONFIGURE_GROUP_TABS'] = 'Agrupación de subpaneis';
$mod_strings['LBL_CONFIGURE_GROUP_TABS_DESC'] = 'Configurar o xeito en que se agrupan os subpaneis na vista de detalle';

// Otras cadenas
$mod_strings['LBL_TRACKERS_TITLE'] = 'Monitorización';
$mod_strings['LBL_TRACKERS_DESCRIPTION'] = 'Registro de las sesiones de usuario y de las acciones sobre registros.';
$mod_strings['LBL_ADMIN_ACTIONS'] = 'Accións de Administración';
$mod_strings['ERR_SYS_GEN_PWD_TPL_NOT_SELECTED'] = 'Especifique o modelo de correo que se enviará ao crear un usuario.';

// Configuración de SinergiaDA
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SECTION'] = 'Configuración de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_GENERAL'] = 'Configuración xeral';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_CACHE'] = 'Caché de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE'] = 'Gardar configuración';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_HELP'] = 'Aplica a configuración xeral e de caché de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_SUCCESS'] = 'Configuración gardada correctamente.';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_ERROR'] = 'Erro ao gardar a configuración. Revise o rexistro do sistema para máis detalles.';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_LABEL'] = 'Activar SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_HELP'] = 'Activa ou desactiva a funcionalidade de SinergiaDA. Se está desactivada, non se amosan os menús nin é posible a sincronización.';
$mod_strings['LBL_STIC_SINERGIADA_URL_LABEL'] = 'URL da instancia';
$mod_strings['LBL_STIC_SINERGIADA_URL_HELP'] = 'URL onde se encontra a instancia de SinergiaDA. Úsase para enlazar e para construír a chamada de sincronización. Se non se indica, asúmese unha instalación estándar en servidores de SinergiaTIC.';
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_LABEL'] = 'Cadea de Encriptación';
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_HELP'] = 'Cadea aleatoria usada por SinergiaDA para encriptar valores na base de datos e segurizar a chamada de sincronización.';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_LABEL'] = 'Publicar datos como táboas';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_HELP'] = 'Selecciona os módulos que se publicarán como táboas en SinergiaDA. Os módulos non seleccionados publicaranse como vistas de MySQL.';
$mod_strings['LBL_STIC_SINERGIADA_INCREMENTAL_LABEL'] = 'Actualización incremental de táboas';
$mod_strings['LBL_STIC_SINERGIADA_INCREMENTAL_HELP'] = 'Cando está activado, os módulos publicados como táboas non se reconstrúen por completo en cada execución: só se actualizan os rexistros modificados desde a última reconstrución. A primeira execución e calquera cambio estrutural forzarán unha reconstrución completa.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_LABEL'] = 'Límite de usuarios non administradores';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_HELP'] = 'Número máximo de usuarios non administradores a procesar. Baleiro ou 0 = sen límite.';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_LABEL'] = 'Permisos por grupo';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_HELP'] = 'Determina se SinergiaDA usará os permisos de acceso a rexistros dos grupos de seguridade de SinergiaCRM.';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_LABEL'] = 'Reconstrución automática';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_HELP'] = 'Executa automaticamente a reconstrución tras eliminar un campo en Estudio ou desinstalar un módulo.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_LABEL'] = 'Activar caché';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_HELP'] = 'Activa ou desactiva a caché de SinergiaDA.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_LABEL'] = 'Unidade de tempo';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_DAYS'] = 'Días';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HOURS'] = 'Horas';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HELP'] = 'Unidade de tempo para a rexeneración da caché (días ou horas).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_LABEL'] = 'Cantidade';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_HELP'] = 'Número de días ou horas entre rexeneracións de caché.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_LABEL'] = 'Hora de rexeneración';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_HELP'] = 'Hora de rexeneración da caché (formato HH, ex. 04).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_LABEL'] = 'Minuto de rexeneración';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_HELP'] = 'Minuto de rexeneración da caché (formato MM, ex. 30).';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA'] = 'Outras Configuracións';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_KEY'] = 'Nova clave';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_VALUE'] = 'Valor';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_ADD'] = 'Engadir configuración';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_HELP'] = 'Configuracións adicionais en formato clave-valor. Úselas con precaución.';
$mod_strings['LBL_STIC_DA_DEBUG_TITLE'] = 'Resultado de depuración';
$mod_strings['LBL_STIC_DA_DEBUG_HIDE'] = 'Ocultar';
$mod_strings['LBL_STIC_DA_DEBUG_SHOW'] = 'Mostrar';
$mod_strings['LBL_STIC_DA_DEBUG_LOADING'] = 'Reconstruíndo con depuración...';
$mod_strings['LBL_STIC_SINERGIADA_ACTIONS_SECTION'] = 'Accións';

// Autenticación OAuth
$mod_strings['LBL_OAUTH_AUTHENTICATION_TITLE'] = 'Autenticación OAuth';
$mod_strings['LBL_OAUTH_AUTH_ENABLE'] = 'Activar autenticación OAuth';
$mod_strings['LBL_OAUTH_AUTH_ENABLE_HELP'] = 'Aa activar esta opción os usuarios poderán autenticarse mediante OAuth 2.0, ademais de facelo con usuario e contraseña. Despois de activala deberase configurar polo menos un dos proveedores externos. Para máis información, consulte a <a href="https://wiki.sinergiatic.org/index.php?title=Usuarios,_Roles,_Grupos_de_seguridad_y_Registro_de_cambios#Autenticaci%C3%B3n_OAuth" target="_blank">documentación</a>.';

// Authentication Portal
$mod_strings['LBL_STIC_PORTAL_ACTIONS'] = 'Accións do portal';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_ONE'] = 'invitación enviada correctamente';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_MANY'] = 'invitacións enviadas correctamente';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_ONE'] = 'solicitude de restablecemento de contrasinal enviada correctamente';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_MANY'] = 'solicitudes de restablecemento de contrasinal enviada correctamente';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_ONE'] = 'rexistro non se puido procesar:';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_MANY'] = 'rexistros non se puideron procesar:';
$mod_strings['LBL_STIC_PORTAL_CONFIG_LINK_TITLE'] = 'Configuración do Portal';
$mod_strings['LBL_STIC_PORTAL_CONFIG_DESCRIPTION'] = 'Configura a autenticacion do portal, a seguridade, a imaxe e as plantillas de correo.';
$mod_strings['LBL_STIC_PORTAL_GENERAL'] = 'Opcións xerais';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_POLICIES'] = 'Politicas de contrasinal';
$mod_strings['LBL_STIC_PORTAL_SECURITY'] = 'Opcións de seguridade';
$mod_strings['LBL_STIC_PORTAL_MAGIC_LINK'] = 'Opcións de enlaces mádxicos';
$mod_strings['LBL_STIC_PORTAL_EMAIL_TEMPLATES'] = 'Plantilla de correo';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS'] = 'Notificacións de seguridade';
$mod_strings['LBL_STIC_PORTAL_BULK_ACTIONS'] = 'Accións masivas';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT'] = 'Rexistro de inicio de sesión';
$mod_strings['LBL_STIC_PORTAL_TITLE'] = 'Título do portal';
$mod_strings['LBL_STIC_PORTAL_LOGO'] = 'Logotipo do portal';
$mod_strings['LBL_STIC_PORTAL_LOCKED_IPS'] = 'IP bloqueadas';
$mod_strings['LBL_STIC_PORTAL_NO_LOCKED_IPS'] = 'Actualmente non hai IP bloqueadas.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Predeterminada (desde Configuración do portal)';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO'] = 'Logotipo actual';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO_HELP'] = 'O logotipo que se mostra actualmente na páxina de login do portal.';
$mod_strings['LBL_STIC_PORTAL_NO_LOGO'] = 'Sen logotipo personalizado (úsase o predeterminado).';
$mod_strings['LBL_STIC_PORTAL_LOGO_HELP'] = 'Formatos permitidos: PNG e JPG. O tamaño máximo depende da configuración do servidor.';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH'] = 'Ancho máximo do logotipo';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH'] = 'Lonxitude mínima do contrasinal';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY'] = 'Cantidade de contrasinais anteriores';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION'] = 'Expiración do contrasinal';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS'] = 'Intentos errados máximos';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION'] = 'Duración do bloqueo';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME'] = 'Días de «Recordarme»';
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT'] = 'Tempo de inactividade da sesión';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION'] = 'Retención da auditoría';
$mod_strings['LBL_STIC_PORTAL_CONCURRENT_SESSIONS'] = 'Sesións concurrentes';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT'] = 'Límite de invitacións por lote';
$mod_strings['LBL_STIC_PORTAL_RECORDS'] = 'Rexistros';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED'] = 'Activar enlace máxico';
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION'] = 'Expiración del enlace máxico';
$mod_strings['LBL_STIC_PORTAL_CHARACTERS'] = 'Caracteres';
$mod_strings['LBL_STIC_PORTAL_ATTEMPTS'] = 'Intentos';
$mod_strings['LBL_STIC_PORTAL_MINUTES'] = 'Minutos';
$mod_strings['LBL_STIC_PORTAL_DAYS'] = 'Días';
$mod_strings['LBL_STIC_PORTAL_DISABLED'] = '(0 = desactivado)';
$mod_strings['LBL_STIC_PORTAL_NEVER'] = '(0 = nunca)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS'] = 'Credencias do portal (Persoas)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS'] = 'Credencias do portal (Organizacións)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET'] = 'Restablecemento do contrasinal';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC'] = 'Enlace máxico';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED'] = 'Activar notificación de contrasinal cambiado';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN'] = 'Activar notificación de novo inicio de sesión';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED'] = 'Activar notificación de conta bloqueada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED'] = 'Activar notificación de restablecemento solicitado';
$mod_strings['LBL_STIC_PORTAL_CREATE'] = 'Crear';
$mod_strings['LBL_STIC_PORTAL_EDIT'] = 'Editar';
$mod_strings['LBL_STIC_PORTAL_VIEW_LOG'] = 'Ver rexistro';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS'] = 'Liberar todos os bloqueos';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS_HELP'] = 'Elimina á vez todos os bloqueos de contas do portal. Se non se intervén, as contas bloqueadas desbloquéanse automaticamente ao finalizar a duración de bloqueo configurada. Use esta opción para desbloquealas inmediatamente.';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS'] = 'Cerrar todas as sesións';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS_HELP'] = 'Cerra todas as sesións activas do portal. Os usuarios deberán iniciar sesión de novo.';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_LOCKOUTS'] = 'Seguro que desexa liberar todos os bloqueos do portal?';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_SESSIONS'] = 'Seguro que desexa cerrar todas as sesións do portal?';
$mod_strings['LBL_STIC_PORTAL_TITLE_HELP'] = 'Nome do portal mostrado na páxina de acceso e nos correos.';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_CONTACTS'] = 'Usuario do portal por defecto (Persoas)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_ACCOUNTS'] = 'Usuario do portal por defecto (Organizacións)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_HELP'] = 'Campo utilizado para asignar o usuario do portal cando se envía unha invitación ou unha solicitude de restablecemento de contrasinal e o rexistro aínda non ten usuario. Por defecto úsase a dirección de correo principal.';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_EMAIL'] = 'Correo electrónico (dirección principal)';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH_HELP'] = 'Ancho máximo en píxeles para o logotipo na páxina de acceso do portal.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH_HELP'] = 'Número mínimo de caracteres dos contrasinais do portal.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY_HELP'] = 'Impide reutilizar os últimos N contrasinais. 0 para desactivar.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION_HELP'] = 'Días ata que o contrasinal caduca e debe cambiarse. 0 para desactivar.';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS_HELP'] = 'Número de intentos errados consecutivos antes de bloquear a conta.';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION_HELP'] = 'Minutos que a conta permanece bloqueada tras superar o máximo de intentos 
errados.';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME_HELP'] = 'Días de validez da cookie «Recordarme».';
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT_HELP'] = 'Minutos de inactividade antes de que caduque a sesión do portal.';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION_HELP'] = 'Días de conservación dos rexistros de auditoría antes de purgalos.';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT_HELP'] = 'Número máximo de rexistros convidables dunha vez desde a acción masiva do listado. Evita esgotamentos de tempo ao enviar lotes grandes de forma simultánea.';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED_HELP'] = 'Permite iniciar sesión mediante un enlace dun só uso enviado por correo, sen contrasinal.';
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION_HELP'] = 'Permite iniciar sesión mediante un enlace dun só uso enviado por correo, sen contrasinal.';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT_HELP'] = 'Consulta os accesos (correctos e errados) con IP, axente de usuario e data.';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS_HELP'] = 'Variables dispoñibles na plantilla:<ul><li>Calquera campo do módulo Persoas, incluidos os campos personalizados creados en Estudio. Por exemplo: $contact_first_name</li><li><b>$portal_app_name</b>: nome da aplicación de destino (se non a hai, usa o título do portal)</li><li><b>$portal_address</b>: URL do portal/aplicación</li><li><b>$portal_reset_link</b>: enlace para establecer ou restablecer o contrasinal</li><li><b>$portal_title</b>: título do portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS_HELP'] = 'Variables dispoñibles na plantilla:<ul><li>Calquera campo do módulo Organizacións, incluidos os campos personalizados creados en Estudio. Por exemplo: $account_name</li><li><b>$portal_app_name</b>: nome da aplicación de destino (se non a hai, usa o título do portal)</li><li><b>$portal_address</b>: URL do portal/aplicación</li><li><b>$portal_reset_link</b>: enlace para establecer ou restablecer o contrasinal</li><li><b>$portal_title</b>: título do portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET_HELP'] = 'Variables de portal:<ul><li><b>$portal_app_name</b>: nome da aplicación de destino (se non a hai, usa o título do portal)</li><li><b>$portal_reset_link</b>: enlace para establecer ou restablecer o contrasinal</li><li><b>$portal_title</b>: título do portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_ACTION_LIMIT'] = 'Demasiados rexistros seleccionados: o máximo é %s rexistros por petición. Só se procesarán os %s primeiros.';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC_HELP'] = 'Variables de portal:<ul><li>$portal_magic_link</b>: enlace de acceso cun clic</li><li><b>$portal_title</b>: título do portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS_HELP'] = 'As notificacións de seguridade informan aos usuarios do portal a través do correo electrónico sobre eventos importantes relacionados coa súa conta. Marque a casilla correspondiente para activar unha notificación e, se o desexa, seleccione unha plantilla de correo electrónico para personalizar a mensaxe. Se non se escolle ninguna plantilla, utilizarase a predeterminada en cada caso. As notificacións que non estean marcadas non se enviarán nunca.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED_HELP'] = 'Envíase ao usuario cando se actualiza o seu contrasinal do portal. Marque a casilla para activala e, opcionalmente, escolla unha plantilla personalizada. Variables dispoñibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN_HELP'] = 'Envíase ao usuario en cada acceso ao portal para que supervise o uso da súa conta. Marque a casilla para activala e, opcionalmente, escolla unha plantilla personalizada. Variables dispoñibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED_HELP'] = 'Envíase ao usuario cando a súa conta se bloquea por reiterados intentos errados de acceso. O usuario non poderá acceder ata que expire o bloqueo ou ata que un administrador o libere. Marque a casilla para activala e, opcionalmente, escolla unha plantilla personalizada. Variables dispoñibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED_HELP'] = 'Envíase ao usuario cando se solicita o restablecemento desde o enlace «Esqueceu o seu contrasinal?». Marque a casilla para activala e, opcionalmente, escolla unha plantilla personalizada. Variables dispoñibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_SUBJECT'] = '$portal_title - O seu contrasinal foi modificada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_BODY'] = 'O seu contrasinal do portal de autenticación foi modificada.\n\nData/hora: $notification_time\nIP: $notification_ip\n\nContacte coa administración do portal se non foi vostede.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_SUBJECT'] = '$portal_title - Novo acceso detectado';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_BODY'] = 'Detectouse un novo acceso no seu nome ao portal de autenticación.\n\nData/hora: $notification_time\nIP: $notification_ip\nNavegador: $notification_ua\n\nContacte coa administración do portal se non foi vostede.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_SUBJECT'] = '$portal_title - A súa conta foi bloqueada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_BODY'] = 'Bloqueouse a súa conta do portal de autenticación por reiterados intentos de acceso errados.\n\nData/hora: $notification_time\nIP: $notification_ip\n\nEspere ao desbloqueo automático para reintentalo ou contacte coa administración do portal.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_SUBJECT'] = '$portal_title - Restablecemento de contrasinal solicitado';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_BODY'] = 'Solicitouse o restablecemento do seu contrasinal do portal de autenticación.\n\nData/hora: $notification_time\nIP: $notification_ip\n\nContacte coa administración do portal se non foi vostede.';
$mod_strings['LBL_STIC_PORTAL_BACK_CONFIG'] = 'Volver a la configuración del portal';
$mod_strings['LBL_STIC_PORTAL_AUDIT_DATE'] = 'Data';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USERNAME'] = 'Usuario';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE'] = 'Tipo';
$mod_strings['LBL_STIC_PORTAL_AUDIT_IP'] = 'Enderezo IP';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT'] = 'Resultado';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USER_AGENT'] = 'Axente de usuario';
$mod_strings['LBL_STIC_PORTAL_AUDIT_NO_RECORDS'] = 'Non se encontraron rexistros';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_SUCCESS'] = 'Éxito';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_FAILURE'] = 'Erro';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_CONTACT'] = 'Contacto';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_ACCOUNT'] = 'Conta';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_RESET_SENT'] = 'Restablecemento do contrasinal';

// ── Portal UI labels and messages ────────────────────────────────────
// Language-independent keys; anonymous portal pages render using the
// instance default language. These must live in this tracked Extension
// source (NOT in the auto-generated custom/modules/.../Ext/Language
// .lang.ext.php files, which SticUpdate/SticRefresh regenerate).
$mod_strings['LBL_PORTAL_UI_PASSWORD'] = 'Contrasinal';
$mod_strings['LBL_PORTAL_UI_MAGIC_LINK'] = 'Enlace máxico';
$mod_strings['LBL_PORTAL_UI_USERNAME'] = 'Nome de usuario';
$mod_strings['LBL_PORTAL_UI_REMEMBER_ME'] = 'Recordarme';
$mod_strings['LBL_PORTAL_UI_SIGN_IN'] = 'Iniciar sesión';
$mod_strings['LBL_PORTAL_UI_SEND_MAGIC'] = 'Enviar enlace máxico';
$mod_strings['LBL_PORTAL_UI_FORGOT'] = 'Esqueceu o seu contrasinal?';
$mod_strings['LBL_PORTAL_UI_AUTHORIZE'] = 'Está iniciando sesión para autorizar a:';
$mod_strings['LBL_PORTAL_UI_SHOW_PASSWORD'] = 'Mostrar Contrasinal';
$mod_strings['LBL_PORTAL_UI_HIDE_PASSWORD'] = 'Ocultar Contrasinal';
$mod_strings['LBL_PORTAL_UI_RESET_PASSWORD'] = 'Restablecer Contrasinal';
$mod_strings['LBL_PORTAL_UI_SEND_RESET'] = 'Enviar enlace de restablecemento';
$mod_strings['LBL_PORTAL_UI_BACK_LOGIN'] = 'Volver ao inicio de sesión';
$mod_strings['LBL_PORTAL_UI_LOG_IN'] = 'Iniciar sesión';
$mod_strings['LBL_PORTAL_UI_NEW_PASSWORD'] = 'Novo contrasinal';
$mod_strings['LBL_PORTAL_UI_SET_NEW_PASSWORD'] = 'Restablecer novo contrasinal';
$mod_strings['LBL_PORTAL_UI_CONFIRM_PASSWORD'] = 'Confirmar contrasinal';
$mod_strings['LBL_PORTAL_UI_CURRENT_PASSWORD'] = 'Contrasinal actual';
$mod_strings['LBL_PORTAL_UI_CONFIRM_NEW_PASSWORD'] = 'Confirmar novo contrasinal';
$mod_strings['LBL_PORTAL_UI_CHANGE_PASSWORD'] = 'Cambiar contrasinal';
$mod_strings['LBL_PORTAL_UI_BACK_PORTAL'] = 'Volver ao portal';
$mod_strings['LBL_PORTAL_UI_LOGOUT'] = 'Cerrar Sesión';
$mod_strings['LBL_PORTAL_UI_MAGIC_CONFIRM'] = 'Pulse o seguinte botón para completar o inicio de sesión.';
$mod_strings['LBL_PORTAL_UI_PASSWORD_SUCCESS'] = 'Contrasinal cambiado correctamente.';
$mod_strings['LBL_PORTAL_MSG_INVALID_OAUTH'] = 'Cliente OAuth o URI de redirección non válidos.';
$mod_strings['LBL_PORTAL_MSG_INVALID_CREDENTIALS'] = 'Credenciais non válidas.';
$mod_strings['LBL_PORTAL_MSG_INVALID_REQUEST'] = 'Solicitude non válida. Inténteo de novo.';
$mod_strings['LBL_PORTAL_MSG_LOCKED_NOTIFY'] = 'Demasiados intentos errados. Se se superou o límite de intentos, terase bloqueado a conta. Recibirá un correo con información ao respecto.';
$mod_strings['LBL_PORTAL_MSG_LOCKED'] = 'Demasiados intentos errados. Inténteo máis tarde ou contacte coa administración do portal.';
$mod_strings['LBL_PORTAL_MSG_INVALID_LINK'] = 'Enlace non válido ou caducado. Solicite un novo.';
$mod_strings['LBL_PORTAL_MSG_SESSION_EXPIRED'] = 'A sesión caducou. Inicie sesión de novo.';
$mod_strings['LBL_PORTAL_MSG_LOGGED_IN'] = 'Iniciou sesión.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_CHANGED_LOGIN'] = 'O seu contrasinal foi cambiado. Inicie sesión co seu novo contrasinal.';
$mod_strings['LBL_PORTAL_MSG_MAGIC_SENT'] = 'Se a conta existe, enviouse un enlace máxico ao seu correo electrónico.';
$mod_strings['LBL_PORTAL_MSG_RESET_SENT'] = 'Se a conta existe, enviouse un enlace de restablecemento ao seu correo electrónico.';
$mod_strings['LBL_PORTAL_MSG_RESET_INVALID'] = 'O enlace de restablecemento de contrasinal non é válido. Solicite un novo.';
$mod_strings['LBL_PORTAL_MSG_RESET_EXPIRED'] = 'O enlace de restablecemento de contrasinal caducou. Solicite un novo.';
$mod_strings['LBL_PORTAL_MSG_RESET_USED'] = 'O enlace de restablecemento de contrasinal xa foi utilizado. Solicite un novo.';
$mod_strings['LBL_PORTAL_MSG_PASSWORDS_MISMATCH'] = 'Os contrasinais non coinciden.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_SUCCESS'] = 'Contrasinal cambiado correctamente.';
$mod_strings['LBL_PORTAL_MSG_POLICY_UPPER'] = 'Requírese polo menos unha letra maiúscula.';
$mod_strings['LBL_PORTAL_MSG_POLICY_LOWER'] = 'Requírese polo menos unha letra minúscula.';
$mod_strings['LBL_PORTAL_MSG_POLICY_NUMBER'] = 'Requírese polo menos un díxito numérico.';
$mod_strings['LBL_PORTAL_MSG_POLICY_SPECIAL'] = 'Requírese polo menos un carácter especial.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MINLEN'] = 'A lonxitude mínima é de %s caracteres.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MAXLEN'] = 'A lonxitude mínima é de 72 caracteres.';
$mod_strings['LBL_PORTAL_MSG_CURRENT_PASSWORD_WRONG'] = 'O contrasinal actual non é correcta.';
$mod_strings['LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY'] = 'Conta bloqueada. Inténteo de novo en %s minutos.';
$mod_strings['LBL_PORTAL_MSG_IP_LOCKED'] = 'Demasiados intentos. Inténtelo más tarde.';
$mod_strings['LBL_PORTAL_ERR_RECORD_NOT_FOUND'] = 'rexistro non encontrado';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL_AVAILABLE'] = 'sen enderezo de correo dispoñible';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL'] = 'sen enderezo de Correo';
$mod_strings['LBL_PORTAL_ERR_EMAIL_FAILED'] = 'erro ao enviar o correo';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_REUSED'] = 'Este contrasinal foi cambiado recentemente. Escolla outro diferente.';
$mod_strings['LBL_PORTAL_MSG_SAVE_ERROR'] = 'Non se puido gardar o cambio. Inténteo de novo';
$mod_strings['LBL_PORTAL_ERR_TEMPLATE_NOACCESS'] = 'non ten acceso á plantilla seleccionada';
