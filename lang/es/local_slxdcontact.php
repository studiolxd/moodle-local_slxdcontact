<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Spanish strings of local_slxdcontact.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['antispamheading'] = 'Antispam';
$string['antispamheading_desc'] = 'El formulario lleva siempre un campo trampa oculto para bots. Si está instalado local_slxdbotguard, sus comprobaciones (entre ellas Cloudflare Turnstile) se pueden activar para este formulario en sus ajustes.';
$string['botguardform'] = 'Formulario de contacto';
$string['botguardform_desc'] = 'Página de contacto y solicitud de información (local/slxdcontact/index.php).';
$string['confirmation'] = 'Gracias. Hemos recibido tu solicitud y te responderemos en <strong>{$a}</strong>.';
$string['course'] = 'Curso';
$string['dataheading'] = 'Correos y solicitudes guardadas';
$string['deleteconfirm'] = '¿Borrar la solicitud de {$a}? No se puede deshacer.';
$string['email'] = 'Correo electrónico';
$string['emailconfirmation_body'] = 'Hemos recibido tu solicitud y te responderemos lo antes posible.';
$string['emailconfirmation_bodycourse'] = 'Hemos recibido tu solicitud sobre {$a->course} y te responderemos lo antes posible.';
$string['emailconfirmation_courselink'] = 'Ver el curso';
$string['emailconfirmation_greeting'] = 'Hola, {$a->name}:';
$string['emailconfirmation_message'] = 'Tu mensaje:';
$string['emailconfirmation_signature'] = 'El equipo de {$a->site}';
$string['emailconfirmation_subject'] = 'Hemos recibido tu solicitud';
$string['emailteam_intro'] = 'Nueva solicitud de contacto.';
$string['emailteam_introcourse'] = 'Nueva solicitud de información sobre el curso {$a}.';
$string['emailteam_reply'] = 'Responde a este correo para contestar a {$a}.';
$string['emailteam_subject'] = 'Solicitud de contacto de {$a}';
$string['emailteam_subjectcourse'] = 'Solicitud de información: {$a}';
$string['error_connection'] = 'No se ha podido enviar tu solicitud: el sitio no ha respondido. Comprueba tu conexión y vuelve a intentarlo.';
$string['error_notsent'] = 'No se ha podido enviar tu solicitud. Inténtalo de nuevo más tarde.';
$string['error_ratelimit'] = 'Has enviado varias solicitudes en poco tiempo. Inténtalo de nuevo más tarde.';
$string['error_session'] = 'Tu sesión ha caducado. Recarga la página y vuelve a enviar el formulario.';
$string['error_spam'] = 'No se ha podido enviar tu solicitud.';
$string['error_toofast'] = 'El formulario se ha enviado demasiado rápido. Revísalo y vuelve a enviarlo.';
$string['event_requestcreated'] = 'Solicitud de contacto enviada';
$string['fieldhidden'] = 'Oculto';
$string['fieldoptional'] = 'Opcional';
$string['fieldrequired'] = 'Obligatorio';
$string['fieldsheading'] = 'Campos';
$string['fieldsheading_desc'] = 'El nombre, el correo y la aceptación de la privacidad están siempre en el formulario. Los demás campos pueden estar ocultos, ser opcionales u obligatorios.';
$string['generalrequest'] = 'Consulta general';
$string['honeypot'] = 'Deja este campo vacío';
$string['intro'] = 'Introducción';
$string['intro_desc'] = 'Texto que se muestra encima del formulario.';
$string['invalidemail_field'] = 'Revisa tu correo electrónico: no parece válido.';
$string['marketingconsent'] = 'Quiero recibir novedades y ofertas por correo electrónico.';
$string['marketingconsent_setting'] = 'Pedir consentimiento comercial';
$string['marketingconsent_setting_desc'] = 'Añade una casilla opcional, sin marcar, para aceptar recibir comunicaciones comerciales. La respuesta se guarda con la solicitud y va en el evento, para otros plugins.';
$string['marketingconsent_short'] = 'Consentimiento comercial';
$string['markhandled'] = 'Marcar como atendida';
$string['markpending'] = 'Marcar como pendiente';
$string['message'] = 'Mensaje';
$string['mintime'] = 'Tiempo mínimo';
$string['mintime_desc'] = 'Segundos que deben pasar entre que se muestra el formulario y se envía, para visitantes sin sesión (0 para no comprobarlo).';
$string['name'] = 'Nombre';
$string['organisation'] = 'Empresa u organización';
$string['pageheading'] = 'Página de contacto';
$string['pageheading_desc'] = 'La página está en <a href="{$a}">{$a}</a>. Añade <code>?courseid=</code> para preseleccionar un curso, por ejemplo en la dirección de solicitud de información de local_slxdcatalogue: <code>/local/slxdcontact/index.php?courseid={courseid}</code>.';
$string['pagetitle'] = 'Contacto';
$string['pageurl'] = 'Enviada desde';
$string['phone'] = 'Teléfono';
$string['pluginname'] = 'Formulario de contacto';
$string['privacy:metadata:email'] = 'La solicitud se envía por correo a los destinatarios configurados en el plugin, y un acuse de recibo a quien la envía.';
$string['privacy:metadata:email:email'] = 'Correo electrónico de la persona.';
$string['privacy:metadata:email:message'] = 'Mensaje de la solicitud.';
$string['privacy:metadata:email:name'] = 'Nombre de la persona.';
$string['privacy:metadata:email:organisation'] = 'Empresa u organización de la persona.';
$string['privacy:metadata:email:phone'] = 'Teléfono de la persona.';
$string['privacy:metadata:request'] = 'Solicitudes de contacto e información enviadas con el formulario.';
$string['privacy:metadata:request:courseid'] = 'Curso sobre el que trata la solicitud.';
$string['privacy:metadata:request:email'] = 'Correo electrónico de la persona.';
$string['privacy:metadata:request:marketingconsent'] = 'Si la persona aceptó recibir comunicaciones comerciales.';
$string['privacy:metadata:request:message'] = 'Mensaje de la solicitud.';
$string['privacy:metadata:request:name'] = 'Nombre de la persona.';
$string['privacy:metadata:request:organisation'] = 'Empresa u organización de la persona.';
$string['privacy:metadata:request:pageurl'] = 'Página del sitio desde la que se envió la solicitud.';
$string['privacy:metadata:request:phone'] = 'Teléfono de la persona.';
$string['privacy:metadata:request:timecreated'] = 'Cuándo se envió la solicitud.';
$string['privacy:metadata:request:userid'] = 'Usuario que envió la solicitud, si había iniciado sesión.';
$string['privacyconsent'] = 'Acepto la política de privacidad.';
$string['privacyconsent_link'] = 'Acepto la <a href="{$a}" target="_blank">política de privacidad</a>.';
$string['privacyconsent_required'] = 'Debes aceptar la política de privacidad.';
$string['privacyurl'] = 'Política de privacidad';
$string['privacyurl_desc'] = 'Dirección de la política de privacidad enlazada desde la aceptación. Puede empezar por / para una dirección de este sitio. Si está vacía, se usa la política del sitio, si la hay.';
$string['ratelimit'] = 'Solicitudes por hora';
$string['ratelimit_desc'] = 'Solicitudes permitidas por hora desde la misma dirección IP, sesión o usuario (0 para no limitarlas).';
$string['recipients'] = 'Destinatarios';
$string['recipients_desc'] = 'Direcciones de correo que reciben las solicitudes, separadas por comas. Si está vacío, se usa el contacto de soporte del sitio.';
$string['reply'] = 'Responder por correo';
$string['replysubject'] = 'Re: {$a}';
$string['requestdeleted'] = 'Solicitud borrada.';
$string['requests'] = 'Solicitudes de contacto';
$string['required_email'] = 'Escribe tu correo electrónico.';
$string['required_message'] = 'Cuéntanos tu consulta.';
$string['required_name'] = 'Escribe tu nombre.';
$string['required_organisation'] = 'Escribe el nombre de tu empresa u organización.';
$string['required_phone'] = 'Escribe tu teléfono.';
$string['retention'] = 'Conservar las solicitudes';
$string['retention_desc'] = 'Una tarea programada borra las solicitudes más antiguas.';
$string['retentionforever'] = 'Siempre';
$string['searchplaceholder'] = 'Nombre, correo, teléfono…';
$string['send'] = 'Enviar';
$string['sendconfirmation'] = 'Acuse de recibo';
$string['sendconfirmation_desc'] = 'Envía a la persona un correo que confirma que se ha recibido la solicitud, con una copia del mensaje.';
$string['showcourses'] = 'Menú de cursos';
$string['showcourses_desc'] = 'Permite elegir el curso sobre el que se pide información: las fichas publicadas de local_slxdcatalogue si está instalado, o los cursos visibles.';
$string['slxdcontact:managerequests'] = 'Cambiar y borrar solicitudes de contacto';
$string['slxdcontact:viewrequests'] = 'Ver solicitudes de contacto';
$string['status'] = 'Estado';
$string['statushandled'] = 'Atendida';
$string['statuspending'] = 'Pendiente';
$string['storerequests'] = 'Guardar las solicitudes';
$string['storerequests_desc'] = 'Guarda las solicitudes en el sitio, en Administración del sitio > Informes > Solicitudes de contacto. Si está desactivado, solo se envían por correo.';
$string['task_cleanup'] = 'Borrar solicitudes de contacto antiguas';
$string['viewrequests'] = 'Ver las solicitudes';
