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
$mod_strings['LBL_SINERGIACRM_TAB_DESCRIPTION'] = 'Opciones de administración de SinergiaCRM';

// Elementos de la sección de administración (títulos y descripciones cortas)
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_LINK_TITLE'] = 'Acciones de validación';
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_DESCRIPTION'] = 'Gestiona las acciones de validación y permite vincularlas a las tareas programadas.';

$mod_strings['LBL_STIC_VALIDATION_RESULTS_LINK_TITLE'] = 'Resultados de validación';
$mod_strings['LBL_STIC_VALIDATION_RESULTS_DESCRIPTION'] = 'Gestiona y revisa los resultados de las acciones de validación.';

$mod_strings['LBL_STIC_CUSTOM_VIEWS_LINK_TITLE'] = 'Vistas personalizadas';
$mod_strings['LBL_STIC_CUSTOM_VIEWS_DESCRIPTION'] = 'Personalización condicional de las vistas de los módulos.';

$mod_strings['LBL_STIC_MESSAGES_QUEUE_LINK_TITLE'] = 'Cola de mensajes de teléfono';
$mod_strings['LBL_STIC_MESSAGES_QUEUE_DESCRIPTION'] = 'Gestión de la cola de mensajes de teléfono (SMS).';

$mod_strings['LBL_STIC_SETTINGS_LINK_TITLE'] = 'Configuración';
$mod_strings['LBL_STIC_SETTINGS_DESCRIPTION'] = 'Opciones de configuración de SinergiaCRM.';

$mod_strings['LBL_STIC_TEST_DATA_LINK_TITLE'] = 'Datos de prueba';
$mod_strings['LBL_STIC_TEST_DATA_DESCRIPTION'] = 'Cargar o eliminar datos de prueba.';

$mod_strings['LBL_STIC_SINERGIADA_LINK_TITLE'] = 'Sinergia Data Analytics';
$mod_strings['LBL_STIC_SINERGIADA_DESCRIPTION'] = 'Reconstruye la integración con Sinergia Data Analytics.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_ERROR'] = 'Se ha excedido el límite de usuarios no administradores en SinergiaDA. Máximo permitido: <b>__max_users__</b>. Valor actual: <b>__enabled_users__</b>. Desactive los usuarios de más y reinténtelo.';

$mod_strings['LBL_STIC_MAIN_MENU_LINK_TITLE'] = 'Menú principal';
$mod_strings['LBL_STIC_MAIN_MENU_DESCRIPTION'] = 'Configuración de la estructura y el contenido del menú';

// Datos de prueba
$mod_strings['LBL_STIC_TEST_DATA_NOTICE'] = '<strong>Importante:</strong> Los registros de prueba cargados en los diferentes módulos no deben usarse para almacenar datos reales, ya que pueden ser eliminados en el futuro.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_LINK_TITLE'] = 'Cargar el conjunto de datos de prueba';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_DESCRIPTION'] = 'Cargar un conjunto de datos de prueba para facilitar el aprendizaje del uso de SinergiaCRM. Estos datos podrán ser eliminados a voluntad en cualquier momento posterior.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_SUCCESS'] = 'Se han insertado los datos de prueba correctamente.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_ERROR'] = 'Se han producido errores al insertar los datos de prueba. Revise el <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_insertSticData">log</a>.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_LINK_TITLE'] = 'Eliminar el conjunto de datos de prueba';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_DESCRIPTION'] = 'Eliminar el conjunto de datos de prueba previamente cargado.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_SUCCESS'] = 'Se han eliminado los datos de prueba correctamente.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_ERROR'] = 'Se han producido errores al eliminar los datos de prueba. Revise el <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_removeSticData">log</a>.';

// SinergiaDA
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_LINK_TITLE'] = 'Reconstruir ahora';
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_DESCRIPTION'] = 'Reconstruye y repara las vistas y los elementos necesarios para la integración con Sinergia Data Analytics. Añade nuevos campos si los hay.';
$mod_strings['LBL_STIC_RUN_SDA_DEBUG_CHECK_LABEL'] = 'Activar modo de depuración';
$mod_strings['LBL_STIC_GO_TO_SDA_LINK_TITLE'] = 'Ir a Sinergia Data Analytics';
$mod_strings['LBL_STIC_GO_TO_SDA_DESCRIPTION'] = 'Abre la instancia de SinergiaDA en una nueva pestaña.';
$mod_strings['LBL_STIC_RUN_SDA_SUCCESS_MSG'] = 'La reconstrucción de Sinergia Data Analytics se ha completado con éxito.';
$mod_strings['LBL_STIC_RUN_SDA_ERROR_MSG'] = 'Durante la reconstrucción de Sinergia Data Analytics se han encontrado los siguientes errores. Contacte con el soporte técnico de SinergiaTIC si lo considera necesario.';

// Menú principal avanzado
$mod_strings['LBL_STIC_MENU_CONFIGURE_TITLE'] = 'Configuración del menú principal';
$mod_strings['LBL_STIC_MENU_ENABLED_NOT_INCLUDED'] = 'Módulos habilitados no incluidos en el menú';
$mod_strings['LBL_STIC_MENU_ENABLED_INCLUDED'] = 'Configuración del menú';
$mod_strings['LBL_STIC_MENU_SAVE'] = 'Guardar y aplicar';
$mod_strings['LBL_STIC_MENU_RESTORE'] = 'Restaurar';
$mod_strings['LBL_STIC_MENU_RESTORE_CONFIRM'] = '¿Restaurar el menu prederminado de SinergiaCRM?';
$mod_strings['LBL_STIC_MENU_INFO'] = 'El menú principal contiene dos tipos de elementos: por un lado, accesos directos a los diferentes módulos de SinergiaCRM y, por el otro, nodos de soporte que pueden usarse para agrupar módulos, enlazar con otros sitios web, etc. Estos últimos se identifican mediante una marca de color en la esquina inferior derecha. Para incluir un módulo en el menú principal debe estar <a href="index.php?module=Administration&action=ConfigureTabs" target="_blank">habilitado</a>. Si ya lo está, puede arrastrarse de la zona de módulos no incluidos (derecha) hacia el nodo del menú donde se desee que aparezca (izquierda). Para reorganizar el menú, arrastre cualquier elemento a la posición deseada. Con el botón derecho del ratón se puede mostrar el menú contextual asociado a cada nodo, que le permitirá crear nuevos nodos (que en el caso de los de soporte pueden apuntar a cualquier URL), duplicarlos, cambiar su nombre (solo en el caso de los nodos de soporte) o eliminarlos. La modificación de nombres de módulos debe hacerse en <a href="index.php?action=wizard&module=Studio&wizard=StudioWizard&option=RenameTabs">Renombrar pestañas</a>.';
$mod_strings['LBL_STIC_MENU_ICONS'] = 'Mostrar iconos de módulos';
$mod_strings['LBL_STIC_MENU_ALL'] = 'Mostrar la opción TODO';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE'] = 'Crear';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE_DEFAULT'] = 'Nuevo nodo';
$mod_strings['LBL_STIC_MENU_COMMAND_RENAME'] = 'Renombrar';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL'] = 'Editar la URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT'] = 'Escriba la URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT_VALIDATE'] = 'Escriba una URL válida';
$mod_strings['LBL_STIC_MENU_COMMAND_REMOVE'] = 'Eliminar';
$mod_strings['LBL_STIC_MENU_COMMAND_DUPLICATE'] = 'Duplicar';
$mod_strings['LBL_STIC_MENU_COMMAND_NEW_MAIN_NODE'] = 'Nuevo nodo principal';
$mod_strings['LBL_STIC_MENU_COMMAND_EXPAND'] = 'Expandir árbol';
$mod_strings['LBL_STIC_MENU_COMMAND_COLLAPSE'] = 'Contraer árbol';

// Cadenas de SuiteCRM modificadas
$mod_strings['LBL_CONFIGURE_GROUP_TABS'] = 'Agrupación de subpaneles';
$mod_strings['LBL_CONFIGURE_GROUP_TABS_DESC'] = 'Configuración de la agrupación de los subpaneles en las vistas de detalle';

// Otras cadenas
$mod_strings['LBL_TRACKERS_TITLE'] = 'Monitorización';
$mod_strings['LBL_TRACKERS_DESCRIPTION'] = 'Registro de las sesiones de usuario y de las acciones sobre registros.';
$mod_strings['LBL_ADMIN_ACTIONS'] = 'Acciones de Administración';
$mod_strings['ERR_SYS_GEN_PWD_TPL_NOT_SELECTED'] = 'Especificar la plantilla de correo que se usará cuando el sistema genere la contraseña de un nuevo usuario.';

// Configuración de SinergiaDA
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SECTION'] = 'Configuración de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_GENERAL'] = 'Configuración general';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_CACHE'] = 'Caché de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE'] = 'Guardar configuración';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_HELP'] = 'Aplica la configuración general y de caché de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_SUCCESS'] = 'Configuración guardada correctamente.';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_ERROR'] = 'Error al guardar la configuración. Revise el registro del sistema para más detalles.';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_LABEL'] = 'Activar SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_HELP'] = 'Activa o desactiva la funcionalidad de SinergiaDA. Si está desactivada, no se muestran los menús ni es posible la sincronización.';
$mod_strings['LBL_STIC_SINERGIADA_URL_LABEL'] = 'URL de la instancia';
$mod_strings['LBL_STIC_SINERGIADA_URL_HELP'] = 'URL donde se encuentra la instancia de SinergiaDA. Se usa para enlazar y para construir la llamada de sincronización. Si no se indica, se asume una instalación estándar en servidores de SinergiaTIC.';
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_LABEL'] = 'Cadena de encriptación';
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_HELP'] = 'Cadena aleatoria usada por SinergiaDA para encriptar valores en la base de datos y segurizar la llamada de sincronización.';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_LABEL'] = 'Publicar datos como tablas';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_HELP'] = 'Selecciona los módulos que se publicarán como tablas en SinergiaDA. Los módulos no seleccionados se publicarán como vistas de MySQL.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_LABEL'] = 'Límite de usuarios no administradores';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_HELP'] = 'Número máximo de usuarios no administradores a procesar. Vacío o 0 = sin límite.';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_LABEL'] = 'Permisos por grupo';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_HELP'] = 'Determina si SinergiaDA usará los permisos de acceso a registros de los grupos de seguridad de SinergiaCRM.';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_LABEL'] = 'Reconstrucción automática';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_HELP'] = 'Ejecuta automáticamente la reconstrucción tras eliminar un campo en Estudio o desinstalar un módulo.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_LABEL'] = 'Activar caché';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_HELP'] = 'Activa o desactiva la caché de SinergiaDA.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_LABEL'] = 'Unidad de tiempo';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_DAYS'] = 'Días';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HOURS'] = 'Horas';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HELP'] = 'Unidad de tiempo para la regeneración de la caché (días o horas).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_LABEL'] = 'Cantidad';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_HELP'] = 'Número de días u horas entre regeneraciones de caché.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_LABEL'] = 'Hora de regeneración';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_HELP'] = 'Hora de regeneración de la caché (formato HH, ej. 04).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_LABEL'] = 'Minuto de regeneración';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_HELP'] = 'Minuto de regeneración de la caché (formato MM, ej. 30).';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA'] = 'Otras configuraciones';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_KEY'] = 'Nueva clave';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_VALUE'] = 'Valor';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_ADD'] = 'Añadir configuración';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_HELP'] = 'Configuraciones adicionales en formato clave-valor. Úselas con precaución.';
$mod_strings['LBL_STIC_DA_DEBUG_TITLE'] = 'Resultado de depuración';
$mod_strings['LBL_STIC_DA_DEBUG_HIDE'] = 'Ocultar';
$mod_strings['LBL_STIC_DA_DEBUG_SHOW'] = 'Mostrar';
$mod_strings['LBL_STIC_DA_DEBUG_LOADING'] = 'Reconstruyendo con depuración...';
$mod_strings['LBL_STIC_SINERGIADA_ACTIONS_SECTION'] = 'Acciones';

// Autenticación OAuth
$mod_strings['LBL_OAUTH_AUTHENTICATION_TITLE'] = 'Autenticación OAuth';
$mod_strings['LBL_OAUTH_AUTH_ENABLE'] = 'Activar autenticación OAuth';
$mod_strings['LBL_OAUTH_AUTH_ENABLE_HELP'] = 'Al activar esta opción los usuarios podrán autenticarse mediante OAuth 2.0, además de hacerlo con usuario y contraseña. Después de activarla se deberá configurar por lo menos uno de los proveedores externos. Para más información, consulte la <a href="https://wiki.sinergiatic.org/index.php?title=Usuarios,_Roles,_Grupos_de_seguridad_y_Registro_de_cambios#Autenticaci%C3%B3n_OAuth" target="_blank">documentación</a>.';

// Authentication Portal
$mod_strings['LBL_STIC_PORTAL_ACTIONS'] = 'Acciones del portal';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_ONE'] = 'invitación enviada correctamente';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_MANY'] = 'invitaciones enviadas correctamente';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_ONE'] = 'solicitud de restablecimiento de contraseña enviada correctamente';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_MANY'] = 'solicitudes de restablecimiento de contraseña enviadas correctamente';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_ONE'] = 'registro no se pudo procesar:';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_MANY'] = 'registros no se pudieron procesar:';
$mod_strings['LBL_STIC_PORTAL_CONFIG_LINK_TITLE'] = 'Configuracion del portal';
$mod_strings['LBL_STIC_PORTAL_CONFIG_DESCRIPTION'] = 'Configura la autenticacion del portal, la seguridad, la imagen y las plantillas de correo.';
$mod_strings['LBL_STIC_PORTAL_GENERAL'] = 'Opciones generales';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_POLICIES'] = 'Politicas de contraseña';
$mod_strings['LBL_STIC_PORTAL_SECURITY'] = 'Opciones de seguridad';
$mod_strings['LBL_STIC_PORTAL_MAGIC_LINK'] = 'Opciones de enlaces mágicos';
$mod_strings['LBL_STIC_PORTAL_EMAIL_TEMPLATES'] = 'Plantillas de correo';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS'] = 'Notificaciones de seguridad';
$mod_strings['LBL_STIC_PORTAL_BULK_ACTIONS'] = 'Acciones masivas';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT'] = 'Registro de inicio de sesión';
$mod_strings['LBL_STIC_PORTAL_TITLE'] = 'Título del portal';
$mod_strings['LBL_STIC_PORTAL_LOGO'] = 'Logotipo del portal';
$mod_strings['LBL_STIC_PORTAL_LOCKED_IPS'] = 'IP bloqueadas';
$mod_strings['LBL_STIC_PORTAL_NO_LOCKED_IPS'] = 'Actualmente no hay IP bloqueadas.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Predeterminado (desde Configuracion del portal)';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO'] = 'Logotipo actual';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO_HELP'] = 'El logotipo que se muestra actualmente en la página de login del portal.';
$mod_strings['LBL_STIC_PORTAL_NO_LOGO'] = 'Sin logotipo personalizado (se usa el predeterminado).';
$mod_strings['LBL_STIC_PORTAL_LOGO_HELP'] = 'Formatos permitidos: PNG y JPG. El tamaño máximo depende de la configuración del servidor.';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH'] = 'Ancho máximo del logotipo';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH'] = 'Longitud mínima de la contraseña';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY'] = 'Cantidad de contraseñas anteriores';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_UPPER'] = 'La contraseña debe contener mayúsculas';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_LOWER'] = 'La contraseña debe contener minúsculas';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_NUMBER'] = 'La contraseña debe contener números';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_SPECIAL'] = 'La contraseña debe contener caracteres especiales';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION'] = 'Expiración de la contraseña';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS'] = 'Intentos fallidos máximos';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION'] = 'Duración del bloqueo';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME'] = 'Días de «Recordarme»';
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT'] = 'Tiempo de inactividad de la sesión';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION'] = 'Retención de la auditoría';
$mod_strings['LBL_STIC_PORTAL_CONCURRENT_SESSIONS'] = 'Sesiones concurrentes';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT'] = 'Límite de invitaciones por lote';
$mod_strings['LBL_STIC_PORTAL_RECORDS'] = 'Registros';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED'] = 'Activar enlace mágico';
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION'] = 'Expiración del enlace mágico';
$mod_strings['LBL_STIC_PORTAL_CHARACTERS'] = 'Caracteres';
$mod_strings['LBL_STIC_PORTAL_ATTEMPTS'] = 'Intentos';
$mod_strings['LBL_STIC_PORTAL_MINUTES'] = 'Minutos';
$mod_strings['LBL_STIC_PORTAL_DAYS'] = 'Días';
$mod_strings['LBL_STIC_PORTAL_DISABLED'] = '(0 = desactivado)';
$mod_strings['LBL_STIC_PORTAL_NEVER'] = '(0 = nunca)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS'] = 'Credenciales del portal (Personas)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS'] = 'Credenciales del portal (Organizaciones)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET'] = 'Restablecimiento de contraseña';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC'] = 'Enlace mágico';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED'] = 'Activar notificación de contraseña cambiada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN'] = 'Activar notificación de nuevo inicio de sesión';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED'] = 'Activar notificación de cuenta bloqueada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED'] = 'Activar notificación de restablecimiento solicitado';
$mod_strings['LBL_STIC_PORTAL_CREATE'] = 'Crear';
$mod_strings['LBL_STIC_PORTAL_EDIT'] = 'Editar';
$mod_strings['LBL_STIC_PORTAL_VIEW_LOG'] = 'Ver registro';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS'] = 'Liberar todos los bloqueos';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS_HELP'] = 'Elimina a la vez todos los bloqueos de cuentas del portal. Si no se interviene, las cuentas bloqueadas se desbloquean automáticamente al finalizar la duración de bloqueo configurada. Use esta opción para desbloquearlas inmediatamente.';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS'] = 'Cerrar todas las sesiones';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS_HELP'] = 'Cierra todas las sesiones activas del portal. Los usuarios deberán iniciar sesión de nuevo.';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_LOCKOUTS'] = '¿Seguro que desea liberar todos los bloqueos del portal?';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_SESSIONS'] = '¿Seguro que desea cerrar todas las sesiones del portal?';
$mod_strings['LBL_STIC_PORTAL_TITLE_HELP'] = 'Nombre del portal mostrado en la página de acceso y en los correos.';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_CONTACTS'] = 'Usuario del portal por defecto (Personas)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_ACCOUNTS'] = 'Usuario del portal por defecto (Organizaciones)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_HELP'] = 'Campo utilizado para asignar el usuario del portal cuando se envía una invitación o una solicitud de restablecimiento de contraseña y el registro aún no tiene usuario. Por defecto se usa la dirección de correo principal.';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_EMAIL'] = 'Correo electrónico (dirección principal)';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH_HELP'] = 'Ancho máximo en píxeles para el logotipo en la página de acceso del portal.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH_HELP'] = 'Número mínimo de caracteres de las contraseñas del portal.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY_HELP'] = 'Impide reutilizar las últimas N contraseñas. 0 para desactivar.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION_HELP'] = 'Días hasta que la contraseña caduca y debe cambiarse. 0 para desactivar.';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS_HELP'] = 'Número de intentos fallidos consecutivos antes de bloquear la cuenta.';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION_HELP'] = 'Minutos que la cuenta permanece bloqueada tras superar el máximo de intentos fallidos.';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME_HELP'] = 'Días de validez de la cookie «Recordarme».';
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT_HELP'] = 'Minutos de inactividad antes de que caduque la sesión del portal.';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION_HELP'] = 'Días de conservación de los registros de auditoría antes de purgarlos.';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT_HELP'] = 'Número máximo de registros invitables de una vez desde la acción masiva del listado. Evita agotamientos de tiempo al enviar lotes grandes de forma simultánea.';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED_HELP'] = 'Permite iniciar sesión mediante un enlace de un solo uso enviado por correo, sin contraseña.';
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION_HELP'] = 'Minutos de validez del enlace mágico tras su envío.';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT_HELP'] = 'Consulta los accesos (correctos y fallidos) con IP, agente de usuario y fecha.';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS_HELP'] = 'Variables disponibles en la plantilla:<ul><li>Cualquier campo del módulo Personas, incluidos los campos personalizados creados en Estudio. Por ejemplo: $contact_first_name</li><li><b>$portal_app_name</b>: nombre de la aplicación de destino (si no la hay, usa el título del portal)</li><li><b>$portal_address</b>: URL del portal/aplicación</li><li><b>$portal_reset_link</b>: enlace para establecer o restablecer la contraseña</li><li><b>$portal_title</b>: título del portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS_HELP'] = 'Variables disponibles en la plantilla:<ul><li>Cualquier campo del módulo Organizaciones, incluidos los campos personalizados creados en Estudio. Por ejemplo: $account_name</li><li><b>$portal_app_name</b>: nombre de la aplicación de destino (si no la hay, usa el título del portal)</li><li><b>$portal_address</b>: URL del portal/aplicación</li><li><b>$portal_reset_link</b>: enlace para establecer o restablecer la contraseña</li><li><b>$portal_title</b>: título del portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET_HELP'] = 'Variables de portal:<ul><li><b>$portal_app_name</b>: nombre de la aplicación de destino (si no la hay, usa el título del portal)</li><li><b>$portal_reset_link</b>: enlace para establecer o restablecer la contraseña</li><li><b>$portal_title</b>: título del portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_ACTION_LIMIT'] = 'Demasiados registros seleccionados: el máximo es %s registros por petición. Solo se procesarán los %s primeros.';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC_HELP'] = 'Variables de portal:<ul><li>$portal_magic_link</b>: enlace de acceso con un clic</li><li><b>$portal_title</b>: título del portal</li></ul>';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS_HELP'] = 'Las notificaciones de seguridad informan a los usuarios del portal a través del correo electrónico sobre eventos importantes relacionados con su cuenta. Marque la casilla correspondiente para activar una notificación y, si lo desea, seleccione una plantilla de correo electrónico para personalizar el mensaje. Si no se elige ninguna plantilla, se utilizará la predeterminada en cada caso. Las notificaciones que no estén marcadas no se enviarán nunca.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED_HELP'] = 'Se envía al usuario cuando se actualiza su contraseña del portal. Marque la casilla para activarla y, opcionalmente, elija una plantilla personalizada. Variables disponibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN_HELP'] = 'Se envía al usuario en cada acceso al portal para que supervise el uso de su cuenta. Marque la casilla para activarla y, opcionalmente, elija una plantilla. Variables disponibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED_HELP'] = 'Se envía al usuario cuando su cuenta se bloquea por reiterados intentos fallidos de acceso. El usuario no podrá acceder hasta que expire el bloqueo o hasta que un administrador lo libere. Marque la casilla para activarla y, opcionalmente, elija una plantilla. Variables disponibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED_HELP'] = 'Se envía al usuario cuando se solicita el restablecimiento desde el enlace «¿Olvidó su contraseña?». Marque la casilla para activarla y, opcionalmente, elija una plantilla. Variables disponibles: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SUBJECT'] = 'Acceso al portal de autenticación de SinergiaCRM';
$mod_strings['LBL_STIC_PORTAL_INVITATION_BODY'] = 'Apreciado/a:<br><br>Se ha creado su cuenta del portal de autenticación de SinergiaCRM.<br><br><strong>Antes de poder acceder al portal deberá establecer su contraseña.</strong><br><br><a href="$portal_reset_link">Establecer contraseña</a><br><br>Después de establecer su contraseña, abra la aplicación: <a href="$portal_address">$portal_address</a><br>Usuario del portal: $contact_stic_portal_username<br><br>El enlace para establecer la contraseña caduca en 24 horas. Si no esperaba este correo, ignórelo.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_SUBJECT'] = '$portal_title - Su contraseña ha sido modificada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_BODY'] = 'Su contraseña del portal de autenticación ha sido modificada.\n\nFecha/hora: $notification_time\nIP: $notification_ip\n\nContacte con la administración del portal si no ha sido usted.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_SUBJECT'] = '$portal_title - Nuevo acceso detectado';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_BODY'] = 'Se ha detectado un nuevo acceso en su nombre al portal de autenticación.\n\nFecha/hora: $notification_time\nIP: $notification_ip\nNavegador: $notification_ua\n\nContacte con la administración del portal si no ha sido usted.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_SUBJECT'] = '$portal_title - Su cuenta ha sido bloqueada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_BODY'] = 'Se ha bloqueado su cuenta del portal de autenticación por reiterados intentos de acceso fallidos.\n\nFecha/hora: $notification_time\nIP: $notification_ip\n\nEspere al desbloqueo automático para reintentarlo o contacte con la administración del portal.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_SUBJECT'] = '$portal_title - Restablecimiento de contraseña solicitado';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_BODY'] = 'Se ha solicitado el restablecimiento de su contraseña del portal de autenticación.\n\nFecha/hora: $notification_time\nIP: $notification_ip\n\nContacte con la administración del portal si no ha sido usted.';
$mod_strings['LBL_STIC_PORTAL_BACK_CONFIG'] = 'Volver a la configuración del portal';
$mod_strings['LBL_STIC_PORTAL_AUDIT_DATE'] = 'Fecha';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USERNAME'] = 'Usuario';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE'] = 'Tipo';
$mod_strings['LBL_STIC_PORTAL_AUDIT_IP'] = 'Dirección IP';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT'] = 'Resultado';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_METHOD'] = 'Motivo / Método';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USER_AGENT'] = 'Agente de usuario';
$mod_strings['LBL_STIC_PORTAL_AUDIT_NO_RECORDS'] = 'No se encontraron registros';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_SUCCESS'] = 'Éxito';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_FAILURE'] = 'Fallo';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_CONTACT'] = 'Contacto';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_ACCOUNT'] = 'Cuenta';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_RESET_SENT'] = 'Restablecimiento de contraseña';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_INVALID_CREDENTIALS'] = 'Credenciales no válidas';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_NOT_FOUND'] = 'Usuario no encontrado';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_LOCKED_OUT'] = 'Cuenta bloqueada';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_IP_LOCKED'] = 'IP bloqueada';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_PASSWORD'] = 'Contraseña';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_INVITATION'] = 'Invitación';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_MAGIC_LINK'] = 'Enlace mágico';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_ADMIN_RESET'] = 'Restablecimiento por el administrador';

// ── Portal UI labels and messages ────────────────────────────────────
// Language-independent keys; anonymous portal pages render using the
// instance default language. These must live in this tracked Extension
// source (NOT in the auto-generated custom/modules/.../Ext/Language
// .lang.ext.php files, which SticUpdate/SticRefresh regenerate).
$mod_strings['LBL_PORTAL_UI_PASSWORD'] = 'Contraseña';
$mod_strings['LBL_PORTAL_UI_MAGIC_LINK'] = 'Enlace mágico';
$mod_strings['LBL_PORTAL_UI_USERNAME'] = 'Nombre de usuario';
$mod_strings['LBL_PORTAL_UI_REMEMBER_ME'] = 'Recordarme';
$mod_strings['LBL_PORTAL_UI_SIGN_IN'] = 'Iniciar sesión';
$mod_strings['LBL_PORTAL_UI_SEND_MAGIC'] = 'Enviar enlace mágico';
$mod_strings['LBL_PORTAL_UI_FORGOT'] = '¿Olvidó su contraseña?';
$mod_strings['LBL_PORTAL_UI_AUTHORIZE'] = 'Está iniciando sesión para autorizar a:';
$mod_strings['LBL_PORTAL_UI_SHOW_PASSWORD'] = 'Mostrar contraseña';
$mod_strings['LBL_PORTAL_UI_HIDE_PASSWORD'] = 'Ocultar contraseña';
$mod_strings['LBL_PORTAL_UI_RESET_PASSWORD'] = 'Restablecer contraseña';
$mod_strings['LBL_PORTAL_UI_SEND_RESET'] = 'Enviar enlace de restablecimiento';
$mod_strings['LBL_PORTAL_UI_BACK_LOGIN'] = 'Volver al inicio de sesión';
$mod_strings['LBL_PORTAL_UI_LOG_IN'] = 'Iniciar sesión';
$mod_strings['LBL_PORTAL_UI_NEW_PASSWORD'] = 'Nueva contraseña';
$mod_strings['LBL_PORTAL_UI_SET_NEW_PASSWORD'] = 'Establecer nueva contraseña';
$mod_strings['LBL_PORTAL_UI_CONFIRM_PASSWORD'] = 'Confirmar contraseña';
$mod_strings['LBL_PORTAL_UI_CURRENT_PASSWORD'] = 'Contraseña actual';
$mod_strings['LBL_PORTAL_UI_CONFIRM_NEW_PASSWORD'] = 'Confirmar nueva contraseña';
$mod_strings['LBL_PORTAL_UI_CHANGE_PASSWORD'] = 'Cambiar contraseña';
$mod_strings['LBL_PORTAL_UI_BACK_PORTAL'] = 'Volver al portal';
$mod_strings['LBL_PORTAL_UI_LOGOUT'] = 'Cerrar sesión';
$mod_strings['LBL_PORTAL_UI_MAGIC_CONFIRM'] = 'Pulse el siguiente botón para completar el inicio de sesión.';
$mod_strings['LBL_PORTAL_UI_PASSWORD_SUCCESS'] = 'Contraseña cambiada correctamente.';
$mod_strings['LBL_PORTAL_MSG_INVALID_OAUTH'] = 'Cliente OAuth o URI de redirección no válidos.';
$mod_strings['LBL_PORTAL_MSG_INVALID_CREDENTIALS'] = 'Credenciales no válidas.';
$mod_strings['LBL_PORTAL_MSG_INVALID_REQUEST'] = 'Solicitud no válida. Inténtelo de nuevo.';
$mod_strings['LBL_PORTAL_MSG_LOCKED_NOTIFY'] = 'Demasiados intentos fallidos. Si se superó el límite de intentos, se habrá bloqueado la cuenta. Recibirá un correo con información al respecto.';
$mod_strings['LBL_PORTAL_MSG_LOCKED'] = 'Demasiados intentos fallidos. Inténtelo más tarde o contacte con la administración del portal.';
$mod_strings['LBL_PORTAL_MSG_INVALID_LINK'] = 'Enlace no válido o caducado. Solicite uno nuevo.';
$mod_strings['LBL_PORTAL_MSG_SESSION_EXPIRED'] = 'La sesión ha caducado. Inicie sesión de nuevo.';
$mod_strings['LBL_PORTAL_MSG_LOGGED_IN'] = 'Ha iniciado sesión.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_CHANGED_LOGIN'] = 'Su contraseña ha sido cambiada. Inicie sesión con su nueva contraseña.';
$mod_strings['LBL_PORTAL_MSG_MAGIC_SENT'] = 'Si la cuenta existe, se ha enviado un enlace mágico a su correo electrónico.';
$mod_strings['LBL_PORTAL_MSG_RESET_SENT'] = 'Si la cuenta existe, se ha enviado un enlace de restablecimiento a su correo electrónico.';
$mod_strings['LBL_PORTAL_MSG_RESET_INVALID'] = 'El enlace de restablecimiento de contraseña no es válido. Solicite uno nuevo.';
$mod_strings['LBL_PORTAL_MSG_RESET_EXPIRED'] = 'El enlace de restablecimiento de contraseña ha caducado. Solicite uno nuevo.';
$mod_strings['LBL_PORTAL_MSG_RESET_USED'] = 'El enlace de restablecimiento de contraseña ya ha sido utilizado. Solicite uno nuevo.';
$mod_strings['LBL_PORTAL_MSG_PASSWORDS_MISMATCH'] = 'Las contraseñas no coinciden.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_SUCCESS'] = 'Contraseña cambiada correctamente.';
$mod_strings['LBL_PORTAL_MSG_POLICY_UPPER'] = 'Se requiere al menos una letra mayúscula.';
$mod_strings['LBL_PORTAL_MSG_POLICY_LOWER'] = 'Se requiere al menos una letra minúscula.';
$mod_strings['LBL_PORTAL_MSG_POLICY_NUMBER'] = 'Se requiere al menos un número.';
$mod_strings['LBL_PORTAL_MSG_POLICY_SPECIAL'] = 'Se requiere al menos un carácter especial.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MINLEN'] = 'La longitud mínima es de %s caracteres.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MAXLEN'] = 'La longitud máxima es de 72 caracteres.';
$mod_strings['LBL_PORTAL_MSG_CURRENT_PASSWORD_WRONG'] = 'La contraseña actual no es correcta.';
$mod_strings['LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY'] = 'Cuenta bloqueada. Inténtelo de nuevo en %s minutos.';
$mod_strings['LBL_PORTAL_MSG_IP_LOCKED'] = 'Demasiados intentos. Inténtelo más tarde.';
$mod_strings['LBL_PORTAL_ERR_RECORD_NOT_FOUND'] = 'registro no encontrado';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL_AVAILABLE'] = 'sin dirección de correo disponible';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL'] = 'sin dirección de correo';
$mod_strings['LBL_PORTAL_ERR_EMAIL_FAILED'] = 'fallo al enviar el correo';
$mod_strings['LBL_PORTAL_UI_HELP_MIN'] = 'Longitud mínima de %s caracteres.';
$mod_strings['LBL_PORTAL_UI_REQ_UPPER'] = 'Debe contener una letra mayúscula.';
$mod_strings['LBL_PORTAL_UI_REQ_LOWER'] = 'Debe contener una letra minúscula.';
$mod_strings['LBL_PORTAL_UI_REQ_NUMBER'] = 'Debe contener un número.';
$mod_strings['LBL_PORTAL_UI_REQ_SPECIAL'] = 'Debe contener un carácter especial.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_REUSED'] = 'Esta contraseña se ha utilizado recientemente. Elija otra diferente.';
$mod_strings['LBL_PORTAL_MSG_SAVE_ERROR'] = 'No se pudo guardar el cambio. Inténtelo de nuevo.';
$mod_strings['LBL_PORTAL_ERR_TEMPLATE_NOACCESS'] = 'no tiene acceso a la plantilla seleccionada';
