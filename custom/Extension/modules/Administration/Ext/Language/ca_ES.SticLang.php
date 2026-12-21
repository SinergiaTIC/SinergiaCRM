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

// Secció d'administració de SinergiaCRM
$mod_strings['LBL_SINERGIACRM_TAB_TITLE'] = 'SinergiaCRM';
$mod_strings['LBL_SINERGIACRM_TAB_DESCRIPTION'] = "Opcions d'administració de SinergiaCRM";

// Elements de la secció d'administració (títols i descripcions curtes)
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_LINK_TITLE'] = 'Accions de validació';
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_DESCRIPTION'] = 'Gestiona les accions de validació i permet vincular-les a les tasques programades.';

$mod_strings['LBL_STIC_VALIDATION_RESULTS_LINK_TITLE'] = 'Resultats de validació';
$mod_strings['LBL_STIC_VALIDATION_RESULTS_DESCRIPTION'] = 'Gestiona i revisa els resultats de les accions de validació.';

$mod_strings['LBL_STIC_CUSTOM_VIEWS_LINK_TITLE'] = 'Vistes personalitzades';
$mod_strings['LBL_STIC_CUSTOM_VIEWS_DESCRIPTION'] = 'Personalització condicional de les vistes dels mòduls.';

$mod_strings['LBL_STIC_MESSAGES_QUEUE_LINK_TITLE'] = 'Cua de missatges de telèfon';
$mod_strings['LBL_STIC_MESSAGES_QUEUE_DESCRIPTION'] = 'Gestió de la cua de missatges de telèfon (SMS).';

$mod_strings['LBL_STIC_SETTINGS_LINK_TITLE'] = 'Configuració';
$mod_strings['LBL_STIC_SETTINGS_DESCRIPTION'] = 'Opcions de configuració de SinergiaCRM.';

$mod_strings['LBL_STIC_TEST_DATA_LINK_TITLE'] = 'Dades de prova';
$mod_strings['LBL_STIC_TEST_DATA_DESCRIPTION'] = 'Carrega o elimina dades de prova.';

$mod_strings['LBL_STIC_SINERGIADA_LINK_TITLE'] = 'Sinergia Data Analytics';
$mod_strings['LBL_STIC_SINERGIADA_DESCRIPTION'] = 'Reconstrueix la integració amb Sinergia Data Analytics.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_ERROR'] = "S'ha excedit el límit d'usuaris no administradors a SinergiaDA. Màxim permès: <b>__max_users__</b>. Valor actual: <b>__enabled_users__</b>. Desactiveu els usuaris que calgui i torneu a provar-ho.";

$mod_strings['LBL_STIC_MAIN_MENU_LINK_TITLE'] = 'Menú principal';
$mod_strings['LBL_STIC_MAIN_MENU_DESCRIPTION'] = "Configuració de l'estructura i el contingut del menú";

// Dades de prova
$mod_strings['LBL_STIC_TEST_DATA_NOTICE'] = "<strong>Important:</strong> Els registres de prova carregats als diferents mòduls no s'han de fer servir per emmagatzemar dades reals, ja que poden ser eliminats en el futur.";
$mod_strings['LBL_STIC_TEST_DATA_INSERT_LINK_TITLE'] = 'Carrega el conjunt de dades de prova';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_DESCRIPTION'] = "Carrega un conjunt de dades de prova per facilitar l'aprenentatge de l'ús de SinergiaCRM. Aquestes dades podran ser eliminades lliurement en qualsevol moment posterior.";
$mod_strings['LBL_STIC_TEST_DATA_INSERT_SUCCESS'] = 'Dades de prova carregades correctament.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_ERROR'] = 'Hi ha hagut errors al carregar les dades de prova. Reviseu el <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_insertSticData">log</a>.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_LINK_TITLE'] = 'Elimina el conjunt de dades de prova';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_DESCRIPTION'] = 'Elimina el conjunt de dades de prova prèviament carregat.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_SUCCESS'] = 'Dades de prova eliminades correctament.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_ERROR'] = "Hi ha hagut errors a l'eliminar les dades de prova. " & 'Reviseu el <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_removeSticData">log</a>.';

// SinergiaDA
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_LINK_TITLE'] = 'Reconstrueix ara';
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_DESCRIPTION'] = "Reconstrueix i repara les vistes i els elements necessaris per a la integració amb Sinergia Data Analytics. Si n'hi ha, afegeix els nous camps.";
$mod_strings['LBL_STIC_RUN_SDA_DEBUG_CHECK_LABEL'] = 'Activa el mode de depuració';
$mod_strings['LBL_STIC_GO_TO_SDA_LINK_TITLE'] = 'Ves a Sinergia Data Analytics';
$mod_strings['LBL_STIC_GO_TO_SDA_DESCRIPTION'] = "Obre la instància de SinergiaDA en una nova pestanya.";
$mod_strings['LBL_STIC_RUN_SDA_SUCCESS_MSG'] = 'La reconstrucció de Sinergia Data Analytics ha acabat correctament.';
$mod_strings['LBL_STIC_RUN_SDA_ERROR_MSG'] = "Durant la reconstrucció de Sinergia Data Analytics s'han trobat els següents errors. Contacteu amb el suport tècnic de SinergiaTIC si ho considereu necessari.";

// Menú principal avançat
$mod_strings['LBL_STIC_MENU_CONFIGURE_TITLE'] = 'Configuració del menú principal';
$mod_strings['LBL_STIC_MENU_ENABLED_NOT_INCLUDED'] = 'Mòduls habilitats no inclosos al menú';
$mod_strings['LBL_STIC_MENU_ENABLED_INCLUDED'] = 'Configuració del menú';
$mod_strings['LBL_STIC_MENU_SAVE'] = 'Desa i aplica';
$mod_strings['LBL_STIC_MENU_RESTORE'] = 'Restaura';
$mod_strings['LBL_STIC_MENU_RESTORE_CONFIRM'] = 'Restaurar el menú predeterminat de SinergiaCRM?';
$mod_strings['LBL_STIC_MENU_INFO'] = 'El menú principal conté dos tipus d\'elements: d\'una banda, dreceres als diferents mòduls de SinergiaCRM i, de l\'altra, nodes de suport que es poden fer servir per agrupar mòduls, enllaçar amb altres llocs web, etc. Aquests últims s\'identifiquen mitjançant una marca de color a la part inferior dreta. Per incloure un mòdul al menú principal cal que estigui <a href="index.php?module=Administration&action=ConfigureTabs" target="_blank">habilitat</a>. Si ja ho està, podeu arrossegar-lo des de la zona de mòduls no inclosos (dreta) cap al node del menú on vulgueu que aparegui (esquerra). Per reorganitzar el menú, arrossegueu qualsevol element a la posició desitjada. Amb el botó dret del ratolí podeu mostrar el menú contextual associat a cada node, que us permetrà crear-ne de nous (que en el cas dels de suport poden apuntar a qualsevol URL), duplicar-los, canviar-ne el nom (només en el cas dels nodes de suport) o eliminar-los. La modificació de noms de mòduls s\'ha de fer a <a href="index.php?action=wizard&module=Studio&wizard=StudioWizard&option=RenameTabs">Reanomena pestanyes</a>.';
$mod_strings['LBL_STIC_MENU_ICONS'] = 'Mostra les icones dels mòduls';
$mod_strings['LBL_STIC_MENU_ALL'] = "Mostra l'opció TOT";
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE'] = 'Crea';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE_DEFAULT'] = 'Nou node';
$mod_strings['LBL_STIC_MENU_COMMAND_RENAME'] = 'Canvia el nom';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL'] = 'Edita la URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT'] = 'Introduïu la URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT_VALIDATE'] = 'Introduïu una URL vàlida';
$mod_strings['LBL_STIC_MENU_COMMAND_REMOVE'] = 'Elimina';
$mod_strings['LBL_STIC_MENU_COMMAND_DUPLICATE'] = 'Duplica';
$mod_strings['LBL_STIC_MENU_COMMAND_NEW_MAIN_NODE'] = 'Nou node principal';
$mod_strings['LBL_STIC_MENU_COMMAND_EXPAND'] = "Expandeix l'arbre";
$mod_strings['LBL_STIC_MENU_COMMAND_COLLAPSE'] = "Contrau l'arbre";

// Cadenes de SuiteCRM modificades
$mod_strings['LBL_CONFIGURE_GROUP_TABS'] = 'Agrupació de subpanells';
$mod_strings['LBL_CONFIGURE_GROUP_TABS_DESC'] = "Configuració de l'agrupació dels subpanells a les vistes de detall";

// Altres cadenes
$mod_strings['LBL_TRACKERS_TITLE'] = 'Monitoratge';
$mod_strings['LBL_TRACKERS_DESCRIPTION'] = "Registre de les sessions d'usuari i de les accions sobre els registres.";
$mod_strings['LBL_ADMIN_ACTIONS'] = "Accions d'Administració";
$mod_strings['ERR_SYS_GEN_PWD_TPL_NOT_SELECTED'] = "Indiqueu la plantilla de correu que es farà servir quan el sistema generi la contrasenya d'un nou usuari.";

// Configuració de SinergiaDA
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SECTION'] = 'Configuració de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_GENERAL'] = 'Configuració general';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_CACHE'] = 'Memòria cau de SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE'] = 'Desa la configuració';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_HELP'] = 'Aplica la configuració general i de memòria cau de SinergiaDA.';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_SUCCESS'] = 'Configuració desada correctament.';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_ERROR'] = "S'ha produït un error al guardar la configuració. Reviseu el registre del sistema per a més detalls.";
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_LABEL'] = 'Activa SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_HELP'] = "Activa o desactiva la funcionalitat de SinergiaDA. Si està desactivada, no es mostren els menús ni és possible la sincronització.";
$mod_strings['LBL_STIC_SINERGIADA_URL_LABEL'] = 'URL de la instància';
$mod_strings['LBL_STIC_SINERGIADA_URL_HELP'] = "URL on es troba la instància de SinergiaDA. Es fa servir per enllaçar-la i per construir la crida de sincronització. Si no s'indica, s'assumeix que es tracta d'una instal·lació estàndard als servidors de SinergiaTIC.";
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_LABEL'] = "Cadena d'encriptació";
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_HELP'] = 'Cadena aleatòria emprada per SinergiaDA per encriptar valors a la base de dades i assegurar la crida de sincronització.';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_LABEL'] = 'Publica les dades com a taules';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_HELP'] = 'Seleccioneu els mòduls que es publicaran com a taules a SinergiaDA. Els mòduls no seleccionats es publicaran com a vistes de MySQL.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_LABEL'] = "Límit d'usuaris no administradors";
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_HELP'] = "Nombre màxim d'usuaris no administradors a processar. Buit o 0 = sense límit.";
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_LABEL'] = 'Permisos per grup';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_HELP'] = "Determina si SinergiaDA aplicarà els permisos d'accés a registres dels grups de seguretat de SinergiaCRM.";
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_LABEL'] = 'Reconstrucció automàtica';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_HELP'] = "Executa automàticament la reconstrucció després d'eliminar un camp a l'Estudi o de desinstal·lar un mòdul.";
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_LABEL'] = 'Activa la memòria cau';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_HELP'] = 'Activa o desactiva la memòria cau de SinergiaDA.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_LABEL'] = 'Unitat de temps';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_DAYS'] = 'Dies';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HOURS'] = 'Hores';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HELP'] = 'Unitat de temps per a la regeneració de la memòria cau (dies o hores).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_LABEL'] = 'Quantitat';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_HELP'] = 'Nombre de dies o hores entre regeneracions de la memòria cau.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_LABEL'] = 'Hora de regeneració';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_HELP'] = 'Hora de regeneració de la memòria cau (format HH, ex. 04).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_LABEL'] = 'Minut de regeneració';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_HELP'] = 'Minut de regeneració de la memòria cau (format MM, ex. 30).';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA'] = 'Altres configuracions';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_KEY'] = 'Nova clau';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_VALUE'] = 'Valor';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_ADD'] = 'Afegeix la configuració';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_HELP'] = 'Configuracions addicionals en format clau-valor. Feu-les servir amb precaució.';
$mod_strings['LBL_STIC_DA_DEBUG_TITLE'] = 'Resultat de depuració';
$mod_strings['LBL_STIC_DA_DEBUG_HIDE'] = 'Amaga';
$mod_strings['LBL_STIC_DA_DEBUG_SHOW'] = 'Mostra';
$mod_strings['LBL_STIC_DA_DEBUG_LOADING'] = 'Reconstruint amb depuració...';
$mod_strings['LBL_STIC_SINERGIADA_ACTIONS_SECTION'] = 'Accions';

// Autenticació OAuth
$mod_strings['LBL_OAUTH_AUTHENTICATION_TITLE'] = 'Autenticació OAuth';
$mod_strings['LBL_OAUTH_AUTH_ENABLE'] = "Activa l'autenticació OAuth";
$mod_strings['LBL_OAUTH_AUTH_ENABLE_HELP'] = "Si activeu aquesta opció, els usuaris podran autenticar-se mitjançant OAuth 2.0, a més de poder fer-ho amb usuari i contrasenya. Després d'activar aquesta opció s'haurà de configurar, com a mínim, un dels proveïdors externs. Per a més informació, consulteu la <a href='https://wiki.sinergiatic.org/index.php?title=Usuarios,_Roles,_Grupos_de_seguridad_y_Registro_de_cambios#Autenticaci%C3%B3n_OAuth' target='_blank'>documentació</a>.";

// Portal d'autenticació
$mod_strings['LBL_STIC_PORTAL_ACTIONS'] = 'Accions del portal';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_ONE'] = 'invitació enviada correctament';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_MANY'] = 'invitacions enviades correctament';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_ONE'] = 'sol·licitud de restabliment de contrasenya enviada correctament';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_MANY'] = 'sol·licituds de restabliment de contrasenya enviades correctament';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_ONE'] = "registre no s'ha pogut processar:";
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_MANY'] = "registres no s'han pogut processar:";
$mod_strings['LBL_STIC_PORTAL_CONFIG_LINK_TITLE'] = 'Configuració del portal';
$mod_strings['LBL_STIC_PORTAL_CONFIG_DESCRIPTION'] = "Configura l'autenticació del portal, la seguretat, la imatge i les plantilles de correu.";
$mod_strings['LBL_STIC_PORTAL_GENERAL'] = 'Opcions generals';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_POLICIES'] = 'Polítiques de contrasenya';
$mod_strings['LBL_STIC_PORTAL_SECURITY'] = 'Opcions de seguretat';
$mod_strings['LBL_STIC_PORTAL_MAGIC_LINK'] = "Opcions d'enllaços màgics";
$mod_strings['LBL_STIC_PORTAL_EMAIL_TEMPLATES'] = 'Plantilles de correu';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS'] = 'Notificacions de seguretat';
$mod_strings['LBL_STIC_PORTAL_BULK_ACTIONS'] = 'Accions massives';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT'] = "Registre d'inici de sessió";
$mod_strings['LBL_STIC_PORTAL_TITLE'] = 'Títol del portal';
$mod_strings['LBL_STIC_PORTAL_LOGO'] = 'Logotip del portal';
$mod_strings['LBL_STIC_PORTAL_LOCKED_IPS'] = 'IP bloquejades';
$mod_strings['LBL_STIC_PORTAL_NO_LOCKED_IPS'] = 'Actualment no hi ha IP bloquejades.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Predeterminada (de la Configuració del portal)';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO'] = 'Logotip actual';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO_HELP'] = "El logotip que es mostra actualment a la pàgina d'inici de sessió del portal.";
$mod_strings['LBL_STIC_PORTAL_NO_LOGO'] = "Sense logotip personalitzat (es fa servir el predeterminat).";
$mod_strings['LBL_STIC_PORTAL_LOGO_HELP'] = 'Formats permesos: PNG i JPG. La mida màxima depèn de la configuració del servidor.';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH'] = 'Amplada màxima del logotip';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH'] = 'Longitud mínima de la contrasenya';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY'] = 'Quantitat de contrasenyes anteriors';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION'] = 'Caducitat de la contrasenya';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS'] = 'Intents fallits màxims';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION'] = 'Durada del blocatge';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME'] = "Dies de «Recorda'm»";
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT'] = "Temps d'inactivitat de la sessió";
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION'] = "Retenció de l'auditoria";
$mod_strings['LBL_STIC_PORTAL_CONCURRENT_SESSIONS'] = 'Sessions concurrents';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT'] = "Límit d'invitacions per lot";
$mod_strings['LBL_STIC_PORTAL_RECORDS'] = 'Registres';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED'] = "Activa l'enllaç màgic";
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION'] = "Caducitat de l'enllaç màgic";
$mod_strings['LBL_STIC_PORTAL_CHARACTERS'] = 'Caràcters';
$mod_strings['LBL_STIC_PORTAL_ATTEMPTS'] = 'Intents';
$mod_strings['LBL_STIC_PORTAL_MINUTES'] = 'Minuts';
$mod_strings['LBL_STIC_PORTAL_DAYS'] = 'Dies';
$mod_strings['LBL_STIC_PORTAL_DISABLED'] = '(0 = desactivat)';
$mod_strings['LBL_STIC_PORTAL_NEVER'] = '(0 = mai)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS'] = 'Credencials del portal (Persones)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS'] = 'Credencials del portal (Organitzacions)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET'] = 'Restabliment de contrasenya';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC'] = 'Enllaç màgic';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED'] = 'Activa la notificació de contrasenya canviada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN'] = 'Activa la notificació de nou inici de sessió';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED'] = 'Activa la notificació de compte bloquejat';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED'] = 'Activa la notificació de restabliment sol·licitat';
$mod_strings['LBL_STIC_PORTAL_CREATE'] = 'Crea';
$mod_strings['LBL_STIC_PORTAL_EDIT'] = 'Edita';
$mod_strings['LBL_STIC_PORTAL_VIEW_LOG'] = 'Mostra el registre';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS'] = 'Allibera tots els blocatges';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS_HELP'] = "Elimina d'un sol cop tots els bloquejos de comptes del portal. Si no s'hi actua, els comptes bloquejats es desbloquegen automàticament en finalitzar la durada de bloqueig configurada. Feu servir aquesta opció per desbloquejar-los immediatament.";
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS'] = 'Tanca totes les sessions';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS_HELP'] = "Tanca totes les sessions actives del portal. Els usuaris hauran de tornar a iniciar la sessió.";
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_LOCKOUTS'] = 'Segur que voleu alliberar tots els bloquejos del portal?';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_SESSIONS'] = 'Segur que voleu tancar totes les sessions del portal?';
$mod_strings['LBL_STIC_PORTAL_TITLE_HELP'] = "Nom del portal que es mostra a la pàgina d'accés i als correus.";
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_CONTACTS'] = 'Usuari del portal per defecte (Persones)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_ACCOUNTS'] = 'Usuari del portal per defecte (Organitzacions)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_HELP'] = "Camp utilitzat per assignar l'usuari del portal quan s'envia una invitació o una sol·licitud de restabliment de contrasenya i el registre encara no en té. Per defecte es fa servir l'adreça de correu principal.";
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_EMAIL'] = 'Correu electrònic (adreça principal)';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH_HELP'] = "Amplada màxima en píxels del logotip a la pàgina d'accés del portal.";
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH_HELP'] = 'Nombre mínim de caràcters de les contrasenyes del portal.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY_HELP'] = 'Impedeix reutilitzar les últimes N contrasenyes. 0 per desactivar-ho.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION_HELP'] = "Dies fins que la contrasenya caduca i s'ha de canviar. 0 per desactivar-ho.";
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS_HELP'] = "Nombre d'intents fallits consecutius abans de bloquejar el compte.";
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION_HELP'] = "Minuts que el compte resta bloquejat en superar el màxim d'intents fallits.";
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME_HELP'] = "Dies de validesa de la cookie «Recorda'm».";
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT_HELP'] = "Minuts d'inactivitat abans que caduqui la sessió del portal.";
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION_HELP'] = "Dies de conservació dels registres d'auditoria abans de purgar-los.";
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT_HELP'] = "Nombre màxim de registres que es poden convidar d'una vegada des de l'acció massiva del llistat. Evita esgotaments de temps en enviar lots grans de manera simultània.";
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED_HELP'] = "Permet iniciar la sessió mitjançant un enllaç d'un sol ús enviat per correu, sense contrasenya.";
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION_HELP'] = "Minuts de validesa de l'enllaç màgic després de l'enviament.";
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT_HELP'] = "Consulta els accessos (correctes i fallits) amb IP, agent d'usuari i data.";
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS_HELP'] = "Variables disponibles a la plantilla:<ul><li>Qualsevol camp del mòdul Persones, inclosos els camps personalitzats creats a l'Estudi. Per exemple: \$contact_first_name</li><li><b>\$portal_app_name</b>: nom de l'aplicació de destinació (si no n'hi ha, fa servir el títol del portal)</li><li><b>\$portal_address</b>: URL del portal/aplicació</li><li><b>\$portal_reset_link</b>: enllaç per establir o restablir la contrasenya</li><li><b>\$portal_title</b>: títol del portal</li></ul>";
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS_HELP'] = "Variables disponibles a la plantilla:<ul><li>Qualsevol camp del mòdul Organitzacions, inclosos els camps personalitzats creats a l'Estudi. Per exemple: \$account_name</li><li><b>\$portal_app_name</b>: nom de l'aplicació de destinació (si no n'hi ha, fa servir el títol del portal)</li><li><b>\$portal_address</b>: URL del portal/aplicació</li><li><b>\$portal_reset_link</b>: enllaç per establir o restablir la contrasenya</li><li><b>\$portal_title</b>: títol del portal</li></ul>";
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET_HELP'] = "Variables del portal:<ul><li><b>\$portal_app_name</b>: nom de l'aplicació de destinació (si no n'hi ha, fa servir el títol del portal)</li><li><b>\$portal_reset_link</b>: enllaç per establir o restablir la contrasenya</li><li><b>\$portal_title</b>: títol del portal</li></ul>";
$mod_strings['LBL_STIC_PORTAL_ACTION_LIMIT'] = 'Massa registres seleccionats: el màxim és de %s registres per petició. Només es processaran els %s primers.';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC_HELP'] = "Variables del portal:<ul><li>\$portal_magic_link</b>: enllaç d'accés d'un sol clic</li><li><b>\$portal_title</b>: títol del portal</li></ul>";
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS_HELP'] = "Les notificacions de seguretat informen els usuaris del portal per correu electrònic dels esdeveniments importants relacionats amb el seu compte. Marqueu la casella corresponent per activar una notificació i, si voleu, seleccioneu una plantilla de correu electrònic per personalitzar el missatge. Si no se'n tria cap, es farà servir la predeterminada en cada cas. Les notificacions que no estiguin marcades no s'enviaran mai.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED_HELP'] = "S'envia a l'usuari quan s'actualitza la seva contrasenya del portal. Marqueu la casella per activar-la i, opcionalment, trieu una plantilla personalitzada. Variables disponibles: <b>\$notification_time</b>, <b>\$notification_ip</b>, <b>\$notification_ua</b>, <b>\$notification_event</b>, <b>\$portal_title</b>, <b>\$contact_full_name</b> / <b>\$account_name</b>.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN_HELP'] = "S'envia a l'usuari en cada accés al portal perquè supervisi l'ús del seu compte. Marqueu la casella per activar-la i, opcionalment, trieu una plantilla. Variables disponibles: <b>\$notification_time</b>, <b>\$notification_ip</b>, <b>\$notification_ua</b>, <b>\$notification_event</b>, <b>\$portal_title</b>, <b>\$contact_full_name</b> / <b>\$account_name</b>.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED_HELP'] = "S'envia a l'usuari quan el seu compte es bloqueja per reiterats intents d'accés fallits. L'usuari no podrà accedir-hi fins que expiri el bloqueig o fins que un administrador l'alliberi. Marqueu la casella per activar-la i, opcionalment, trieu una plantilla. Variables disponibles: <b>\$notification_time</b>, <b>\$notification_ip</b>, <b>\$notification_ua</b>, <b>\$notification_event</b>, <b>\$portal_title</b>, <b>\$contact_full_name</b> / <b>\$account_name</b>.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED_HELP'] = "S'envia a l'usuari quan se sol·licita el restabliment des de l'enllaç «Heu oblidat la contrasenya?». Marqueu la casella per activar-la i, opcionalment, trieu una plantilla. Variables disponibles: <b>\$notification_time</b>, <b>\$notification_ip</b>, <b>\$notification_ua</b>, <b>\$notification_event</b>, <b>\$portal_title</b>, <b>\$contact_full_name</b> / <b>\$account_name</b>.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_SUBJECT'] = '$portal_title - La vostra contrasenya ha estat modificada';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_BODY'] = "La vostra contrasenya del portal d'autenticació ha estat modificada.\n\nData/hora: \$notification_time\nIP: \$notification_ip\n\nContacteu amb l'administració del portal si no heu estat vós.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_SUBJECT'] = '$portal_title - Nou accés detectat';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_BODY'] = "S'ha detectat un nou accés en nom vostre al portal d'autenticació.\n\nData/hora: \$notification_time\nIP: \$notification_ip\nNavegador: \$notification_ua\n\nContacteu amb l'administració del portal si no heu estat vós.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_SUBJECT'] = '$portal_title - El vostre compte ha estat bloquejat';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_BODY'] = "El vostre compte del portal d'autenticació ha estat bloquejat per reiterats intents d'accés fallits.\n\nData/hora: \$notification_time\nIP: \$notification_ip\n\nEspereu el desbloqueig automàtic per tornar-ho a provar o contacteu amb l'administració del portal.";
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_SUBJECT'] = '$portal_title - Restabliment de contrasenya sol·licitat';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_BODY'] = "S'ha sol·licitat el restabliment de la vostra contrasenya del portal d'autenticació.\n\nData/hora: \$notification_time\nIP: \$notification_ip\n\nContacteu amb l'administració del portal si no heu estat vos.";
$mod_strings['LBL_STIC_PORTAL_BACK_CONFIG'] = 'Torna a la configuració del portal';
$mod_strings['LBL_STIC_PORTAL_AUDIT_DATE'] = 'Data';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USERNAME'] = 'Usuari';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE'] = 'Tipus';
$mod_strings['LBL_STIC_PORTAL_AUDIT_IP'] = 'Adreça IP';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT'] = 'Resultat';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USER_AGENT'] = "Agent d'usuari";
$mod_strings['LBL_STIC_PORTAL_AUDIT_NO_RECORDS'] = "No s'ha trobat cap registre";
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_SUCCESS'] = 'Èxit';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_FAILURE'] = 'Error';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_CONTACT'] = 'Persona';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_ACCOUNT'] = 'Organització';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_RESET_SENT'] = 'Restabliment de contrasenya';

// ── Portal UI labels and messages ────────────────────────────────────
// Language-independent keys; anonymous portal pages render using the
// instance default language. These must live in this tracked Extension
// source (NOT in the auto-generated custom/modules/.../Ext/Language
// .lang.ext.php files, which SticUpdate/SticRefresh regenerate).
$mod_strings['LBL_PORTAL_UI_PASSWORD'] = 'Contrasenya';
$mod_strings['LBL_PORTAL_UI_MAGIC_LINK'] = 'Enllaç màgic';
$mod_strings['LBL_PORTAL_UI_USERNAME'] = "Nom d'usuari";
$mod_strings['LBL_PORTAL_UI_REMEMBER_ME'] = "Recorda'm";
$mod_strings['LBL_PORTAL_UI_SIGN_IN'] = 'Inicia la sessió';
$mod_strings['LBL_PORTAL_UI_SEND_MAGIC'] = "Envia l'enllaç màgic";
$mod_strings['LBL_PORTAL_UI_FORGOT'] = 'Heu oblidat la contrasenya?';
$mod_strings['LBL_PORTAL_UI_AUTHORIZE'] = 'Esteu iniciant la sessió per autoritzar:';
$mod_strings['LBL_PORTAL_UI_SHOW_PASSWORD'] = 'Mostra la contrasenya';
$mod_strings['LBL_PORTAL_UI_HIDE_PASSWORD'] = 'Oculta la contrasenya';
$mod_strings['LBL_PORTAL_UI_RESET_PASSWORD'] = 'Restableix la contrasenya';
$mod_strings['LBL_PORTAL_UI_SEND_RESET'] = "Envia l'enllaç de restabliment";
$mod_strings['LBL_PORTAL_UI_BACK_LOGIN'] = "Torna a l'inici de sessió";
$mod_strings['LBL_PORTAL_UI_LOG_IN'] = 'Inicia la sessió';
$mod_strings['LBL_PORTAL_UI_NEW_PASSWORD'] = 'Contrasenya nova';
$mod_strings['LBL_PORTAL_UI_SET_NEW_PASSWORD'] = 'Estableix la contrasenya nova';
$mod_strings['LBL_PORTAL_UI_CONFIRM_PASSWORD'] = 'Confirmeu la contrasenya';
$mod_strings['LBL_PORTAL_UI_CURRENT_PASSWORD'] = 'Contrasenya actual';
$mod_strings['LBL_PORTAL_UI_CONFIRM_NEW_PASSWORD'] = 'Confirmeu la contrasenya nova';
$mod_strings['LBL_PORTAL_UI_CHANGE_PASSWORD'] = 'Canvia la contrasenya';
$mod_strings['LBL_PORTAL_UI_BACK_PORTAL'] = 'Torna al portal';
$mod_strings['LBL_PORTAL_UI_LOGOUT'] = 'Tanca la sessió';
$mod_strings['LBL_PORTAL_UI_MAGIC_CONFIRM'] = "Premeu el botó següent per completar l'inici de sessió.";
$mod_strings['LBL_PORTAL_UI_PASSWORD_SUCCESS'] = 'Contrasenya canviada correctament.';
$mod_strings['LBL_PORTAL_MSG_INVALID_OAUTH'] = 'Client OAuth o URI de redirecció no vàlids.';
$mod_strings['LBL_PORTAL_MSG_INVALID_CREDENTIALS'] = 'Credencials no vàlides.';
$mod_strings['LBL_PORTAL_MSG_INVALID_REQUEST'] = 'Sol·licitud no vàlida. Torneu-ho a provar.';
$mod_strings['LBL_PORTAL_MSG_LOCKED_NOTIFY'] = "Massa intents fallits. Si s'ha superat el límit d'intents, el compte s'haurà bloquejat. Rebreu un correu amb informació al respecte.";
$mod_strings['LBL_PORTAL_MSG_LOCKED'] = "Massa intents fallits. Torneu-ho a provar més tard o contacteu amb l'administració del portal.";
$mod_strings['LBL_PORTAL_MSG_INVALID_LINK'] = 'Enllaç no vàlid o caducat. Sol·liciteu-ne un de nou.';
$mod_strings['LBL_PORTAL_MSG_SESSION_EXPIRED'] = 'La sessió ha caducat. Torneu a iniciar-la.';
$mod_strings['LBL_PORTAL_MSG_LOGGED_IN'] = 'Heu iniciat la sessió.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_CHANGED_LOGIN'] = 'La contrasenya ha estat canviada. Inicieu la sessió amb la contrasenya nova.';
$mod_strings['LBL_PORTAL_MSG_MAGIC_SENT'] = "Si el compte existeix, s'ha enviat un enllaç màgic al vostre correu electrònic.";
$mod_strings['LBL_PORTAL_MSG_RESET_SENT'] = "Si el compte existeix, s'ha enviat un enllaç de restabliment al vostre correu electrònic.";
$mod_strings['LBL_PORTAL_MSG_RESET_INVALID'] = "L'enllaç de restabliment de contrasenya no és vàlid. Sol·liciteu-ne un de nou.";
$mod_strings['LBL_PORTAL_MSG_RESET_EXPIRED'] = "L'enllaç de restabliment de contrasenya ha caducat. Sol·liciteu-ne un de nou.";
$mod_strings['LBL_PORTAL_MSG_RESET_USED'] = "L'enllaç de restabliment de contrasenya ja s'ha utilitzat. Sol·liciteu-ne un de nou.";
$mod_strings['LBL_PORTAL_MSG_PASSWORDS_MISMATCH'] = 'Les contrasenyes no coincideixen.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_SUCCESS'] = 'Contrasenya canviada correctament.';
$mod_strings['LBL_PORTAL_MSG_POLICY_UPPER'] = 'Es requereix almenys una lletra majúscula.';
$mod_strings['LBL_PORTAL_MSG_POLICY_LOWER'] = 'Es requereix almenys una lletra minúscula.';
$mod_strings['LBL_PORTAL_MSG_POLICY_NUMBER'] = 'Es requereix almenys un dígit numèric.';
$mod_strings['LBL_PORTAL_MSG_POLICY_SPECIAL'] = 'Es requereix almenys un caràcter especial.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MINLEN'] = 'La longitud mínima és de %s caràcters.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MAXLEN'] = 'La longitud màxima és de 72 caràcters.';
$mod_strings['LBL_PORTAL_MSG_CURRENT_PASSWORD_WRONG'] = 'La contrasenya actual no és correcta.';
$mod_strings['LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY'] = 'Compte bloquejat. Torneu-ho a provar en %s minuts.';
$mod_strings['LBL_PORTAL_MSG_IP_LOCKED'] = 'Massa intents. Torneu-ho a provar més tard.';
$mod_strings['LBL_PORTAL_ERR_RECORD_NOT_FOUND'] = 'registre no trobat';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL_AVAILABLE'] = 'sense adreça de correu disponible';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL'] = 'sense adreça de correu';
$mod_strings['LBL_PORTAL_ERR_EMAIL_FAILED'] = 'error en enviar el correu';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_REUSED'] = "Aquesta contrasenya s'ha utilitzat recentment. Trieu-ne una de diferent.";
$mod_strings['LBL_PORTAL_MSG_SAVE_ERROR'] = "No s'ha pogut desar el canvi. Torneu-ho a provar.";
$mod_strings['LBL_PORTAL_ERR_TEMPLATE_NOACCESS'] = 'no teniu accés a la plantilla seleccionada';
