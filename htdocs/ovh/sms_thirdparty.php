<?php
/* Copyright (C) 2011 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2010 Jean-Francois FERRY  <jfefe@aternatik.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 *   	\file       htdocs/ovh/sms_thirdparty.php
 *		\ingroup    ovh
 *		\brief
 */

// Load Dolibarr environment
$res=0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/main.inc.php";
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) $res=@include dirname(substr($tmp, 0, ($i+1)))."/main.inc.php";
// Try main.inc.php using relative path
if (! $res && file_exists("../main.inc.php")) $res=@include "../main.inc.php";
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");
/**
 * The main.inc.php has been included so the following variable are now defined:
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */

require_once DOL_DOCUMENT_ROOT."/core/lib/company.lib.php";
require_once DOL_DOCUMENT_ROOT."/societe/class/societe.class.php";
require_once DOL_DOCUMENT_ROOT."/contact/class/contact.class.php";
dol_include_once("/ovh/class/ovhsms.class.php");
dol_include_once("/ovh/lib/ovh.lib.php");


// Load traductions files requiredby by page
$langs->load("companies");
$langs->load("sms");
$langs->load("ovh@ovh");

// Get parameters
$socid = GETPOST('socid', 'int')?GETPOST('socid', 'int'):GETPOST('id', 'int');
$action = GETPOST('action', 'aZ09');
$cancel = GETPOST('cancel', 'alpha');
$mesg='';

// Protection if external user
if ($user->socid > 0) {
	accessforbidden();
}
// Security check
if (!isModEnabled('ovh') || !$user->hasRight('ovh', 'send')) {
	accessforbidden();
}
$result = restrictedArea($user, 'societe', $socid, '&societe');



/*******************************************************************
 * ACTIONS
 ********************************************************************/

// Click on the button to apply a template (FormSms->withtemplates): no sending, FormSms replaces the SMS text by the content of the template
if (GETPOST('modelselected', 'alpha')) {
	$action = 'presend';
}

/* Envoi d'un SMS */
if ($action == 'send' && empty($cancel)) {
	$error=0;

	$smsfrom='';
	if (GETPOST("fromsms")) $smsfrom=GETPOST("fromsms");
	if (empty($smsfrom)) $smsfrom=GETPOST("fromname");
	$sendto     = GETPOST("sendto");
	$receiver   = GETPOST('receiver');
	$body       = GETPOST('message');
	$deliveryreceipt= GETPOST("deliveryreceipt");
	$deferred   = GETPOST('deferred');
	$priority   = GETPOST('priority');
	$class      = GETPOST('class');
	$errors_to  = GETPOST("errorstosms");

	$thirdparty=new Societe($db);
	$thirdparty->fetch($socid);

	$contactid = 0;
	if ($receiver == 'thirdparty') $sendto=$thirdparty->phone;
	if ((empty($sendto) || ! str_replace('+', '', $sendto)) && (! empty($receiver) && $receiver != '-1')) {
		// The receiver must be a contact of the thirdparty
		$receivercontact = new Contact($db);
		if ($receivercontact->fetch((int) $receiver) > 0 && $receivercontact->socid == $thirdparty->id) {
			$sendto=$thirdparty->contact_get_property($receiver, 'mobile');
			$contactid = (int) $receiver;	// To link the event to the contact
		} else {
			$receiver = '';
		}
	}

	// Test param
	if (empty($body)) {
		setEventMessage($langs->trans("ErrorFieldRequired", $langs->transnoentities("Message")), 'errors');
		$action='test';
		$error++;
	}
	if (empty($smsfrom) || ! str_replace('+', '', $smsfrom)) {
		setEventMessage($langs->trans("ErrorFieldRequired", $langs->transnoentities("SmsFrom")), 'errors');
		$action='test';
		$error++;
	}
	if ((empty($sendto) || ! str_replace('+', '', $sendto)) && (empty($receiver) || $receiver == '-1')) {
		setEventMessage($langs->trans("ErrorFieldRequired", $langs->transnoentities("SmsTo")), 'errors');
		$action='test';
		$error++;
	}

	if (! $error) {
		/*$actionmsg2 = $langs->transnoentities('SMSSentBy').' '.$smsfrom;
		if ($body)
		{
			$actionmsg = $langs->transnoentities('SMSFrom').': '.dol_escape_htmltag($smsfrom);
			$actionmsg = dol_concatdesc($actionmsg, $langs->transnoentities('To').': '.dol_escape_htmltag($sendto));
			$actionmsg = dol_concatdesc($actionmsg, $langs->transnoentities('TextUsedInTheMessageBody').":");
			$actionmsg = dol_concatdesc($actionmsg, $body);
		}

		$triggersendname = 'SMS_SENT';*/

		// Make substitutions into message
		$substitutionarrayfortest = getCommonSubstitutionArray($langs, 0, null, $thirdparty);
		complete_substitutions_array($substitutionarrayfortest, $langs, $thirdparty);
		$body=make_substitutions($body, $substitutionarrayfortest);

		require_once DOL_DOCUMENT_ROOT."/core/class/CSMSFile.class.php";

		try {
			//if (empty($sendcontext)) $sendcontext = 'standard';
			$smsfile = new CSMSFile($sendto, $smsfrom, $body, $deliveryreceipt, $deferred, $priority, $class);  // This define OvhSms->login, pass, session and account

			$smsfile->nostop = (bool) GETPOST('disablestop', 'int');
			$smsfile->socid = $socid;
			$smsfile->contact_id = $contactid;
			$smsfile->fk_project = 0;

			// Send the SMS
			$result=$smsfile->sendfile(); // This send SMS. It also includes run of triggers 'SENTBYSMS'.

			if ($result > 0) {
				$object = $thirdparty;

				setEventMessages($langs->trans("SmsSuccessfulySent", $smsfrom, $sendto), null);
				if (!empty($smsfile->errors)) {
					setEventMessages('', $smsfile->errors, 'warnings');	// Some receivers were rejected
				}
			} else {
				setEventMessages($langs->trans("ResultKo").' (sms from '.$smsfrom.' to '.$sendto.')<br>'.$smsfile->error, null, 'errors');
			}
		} catch (Exception $e) {	// For example when no SMS engine is defined
			setEventMessages($langs->trans("ResultKo").'<br>'.$e->getMessage(), null, 'errors');
		}

		$action='';
	}
}




/***************************************************
 * View
 ****************************************************/

$error=0;

llxHeader('', 'Ovh', '');

$form=new Form($db);


if ($socid) {
	if (getDolGlobalString('OVH_OLDAPI')) {
		if (!getDolGlobalString('OVHSMS_SOAPURL')) {
			$error++;
			$langs->load("errors");
			$mesg='<div class="error">'.$langs->trans("ErrorModuleSetupNotComplete").'</div>';
		}
	} else {
		if (!getDolGlobalString('OVHSMS_ACCOUNT')) {
			$error++;
			$langs->load("errors");
			$mesg='<div class="error">'.$langs->trans("ErrorModuleSetupNotComplete").'</div>';
		}
	}

	$sms = new OvhSms($db);

	/*
	 * Load the thirdparty of socid
	 */

	$object = new Societe($db);
	$result = $object->fetch($socid);


	print "<form method=\"POST\" name=\"smsform\" enctype=\"multipart/form-data\" action=\"".$_SERVER["PHP_SELF"].'?id='.$object->id."\">\n";
	print '<input type="hidden" name="token" value="'.newToken().'">';


	/*
	 * Show tabs
	 */
	$head = societe_prepare_head($object);
	print dol_get_fiche_head($head, 'tabSMS', $langs->trans("ThirdParty"), 0, 'company');

	if ($mesg) {
		if (preg_match('/class="error"/', $mesg)) dol_htmloutput_mesg($mesg, '', 'error');
		else {
			dol_htmloutput_mesg($mesg, '', 'ok', 1);
			print '<br>';
		}
	}

	dol_banner_tab($object, 'id', '', $user->hasRight('user', 'user', 'lire') || ! empty($user->admin));

	print '<div class="underbanner clearboth"></div>';

	print load_fiche_titre($langs->trans("Sms"), '', 'phone.png@ovh');

	// Cree l'objet formulaire mail
	include_once DOL_DOCUMENT_ROOT.'/core/class/html.formsms.class.php';
	$formsms = new FormSms($db);
	$formsms->fromtype = 'user';
	$formsms->fromid   = $user->id;
	$formsms->fromname = $user->getFullName($langs);
	$formsms->fromsms = $user->user_mobile;
	$formsms->withfrom=1;
	$formsms->withtosocid=$socid;
	$formsms->withfromreadonly=0;
	$formsms->withto=GETPOST("sendto")?GETPOST("sendto"):1;
	$formsms->withbody=1;
	$formsms->withcancel=0;
	// Array of substitution
	$formsms->substit['__THIRDPARTYREF__']=$object->ref;
	// Array of complementary parameters
	$formsms->param['action']='send';
	$formsms->param['models']='';
	$formsms->param['id']=$object->id;
	$formsms->param['returnurl']=$_SERVER["PHP_SELF"].'?id='.$object->id;

	if (ovhFormSmsHasTemplates()) {	// Combo list of templates, only if supported by the version of Dolibarr
		$formsms->withtemplates = 'thirdparty';
		$formsms->substit = array_merge(ovhGetSmsSubstitutionArray($object), $formsms->substit);
	}

	$formsms->show_form('', 0);

	print dol_get_fiche_end();

	print '<div class="center">';
	print '<input class="button" type="submit" name="sendsms" value="'.dol_escape_htmltag($langs->trans("SendSms")).'">';
	if ($formsms->withcancel) {
		print '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
		print '<input class="button" type="submit" name="cancel" value="'.dol_escape_htmltag($langs->trans("Cancel")).'">';
	}
	print '</div>';

	print "</form>\n";
}


llxFooter();

// End of page
$db->close();
