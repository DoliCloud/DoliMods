<?php
/* Copyright (C) 2007-2011 Laurent Destailleur  <eldy@users.sourceforge.net>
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
 *   	\file       ovh/sms_member.php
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

require_once DOL_DOCUMENT_ROOT."/core/lib/member.lib.php";
require_once DOL_DOCUMENT_ROOT."/adherents/class/adherent.class.php";
require_once DOL_DOCUMENT_ROOT."/adherents/class/adherent_type.class.php";
require_once DOL_DOCUMENT_ROOT."/contact/class/contact.class.php";
dol_include_once("/ovh/class/ovhsms.class.php");
dol_include_once("/ovh/lib/ovh.lib.php");


// Load traductions files requiredby by page
$langs->load("companies");
$langs->load("members");
$langs->load("sms");
$langs->load("ovh@ovh");

// Get parameters
$id = GETPOST('id', 'int');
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
$result = restrictedArea($user, 'adherent', $id);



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
	$body       = GETPOST('message');
	$deliveryreceipt= GETPOST("deliveryreceipt");
	$deferred   = GETPOST('deferred');
	$priority   = GETPOST('priority');
	$class      = GETPOST('class');
	$errors_to  = GETPOST("errorstosms");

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
	if (empty($sendto) || ! str_replace('+', '', $sendto)) {
		setEventMessage($langs->trans("ErrorFieldRequired", $langs->transnoentities("SmsTo")), 'errors');
		$action='test';
		$error++;
	}
	if (! $error) {
		$member = new Adherent($db);
		$member->fetch($id);

		// Make substitutions into message
		$substitutionarrayfortest = getCommonSubstitutionArray($langs, 0, null, $member);
		complete_substitutions_array($substitutionarrayfortest, $langs, $member);
		$body=make_substitutions($body, $substitutionarrayfortest);

		require_once DOL_DOCUMENT_ROOT."/core/class/CSMSFile.class.php";

		try {
			$smsfile = new CSMSFile($sendto, $smsfrom, $body, $deliveryreceipt, $deferred, $priority, $class);  // This define OvhSms->login, pass, session and account

			$smsfile->nostop = (bool) GETPOST('disablestop', 'int');
			$smsfile->member_id = $member->id;	// To link the event to the member
			$smsfile->socid = (int) $member->socid;
			$smsfile->contact_id = 0;
			$smsfile->fk_project = 0;

			$result=$smsfile->sendfile(); // This send SMS

			if ($result > 0) {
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


if ($id) {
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

	$object = new Adherent($db);
	$result = $object->fetch($id);

	$membert = new AdherentType($db);
	$res=$membert->fetch($object->typeid);
	if ($res < 0) dol_print_error($db);

	// Show tabs

	print "<form method=\"POST\" name=\"smsform\" enctype=\"multipart/form-data\" action=\"".$_SERVER["PHP_SELF"].'?id='.$object->id."\">\n";
	print '<input type="hidden" name="token" value="'.newToken().'">';

	$head = member_prepare_head($object);
	print dol_get_fiche_head($head, 'tabSMS', $langs->trans("Member"), 0, 'user');

	if ($mesg) {
		if (preg_match('/class="error"/', $mesg)) dol_htmloutput_mesg($mesg, '', 'error');
		else {
			dol_htmloutput_mesg($mesg, '', 'ok', 1);
			print '<br>';
		}
	}

	if (function_exists('dol_banner_tab')) { // 3.9+
		$linkback = '<a href="'.DOL_URL_ROOT.'/adherents/list.php">'.$langs->trans("BackToList").'</a>';

		dol_banner_tab($object, 'rowid', $linkback);

		print '<div class="underbanner clearboth"></div>';
	} else {
		print '<table class="border centpercent">';

		// Ref
		print '<tr><td width="20%">'.$langs->trans("Ref").'</td>';
		print '<td class="valeur" colspan="2">';
		print $form->showrefnav($object, 'id');
		print '</td></tr>';

		// Login
		if (!getDolGlobalString('ADHERENT_LOGIN_NOT_REQUIRED')) {
			print '<tr><td>'.$langs->trans("Login").' / '.$langs->trans("Id").'</td><td class="valeur" colspan="2">'.$object->login.'&nbsp;</td>';
			print '</tr>';
		}

		// Morphy
		print '<tr><td>'.$langs->trans("Nature").'</td><td class="valeur" >'.$object->getmorphylib().'</td>';
		/*print '<td rowspan="'.$rowspan.'" align="center" valign="middle" width="25%">';
		print $form->showphoto('memberphoto',$object);
		print '</td>';*/
		print '</tr>';

		// Type
		print '<tr><td>'.$langs->trans("Type").'</td><td class="valeur">'.$membert->getNomUrl(1)."</td></tr>\n";

		// Company
		print '<tr><td>'.$langs->trans("Company").'</td><td class="valeur">'.$object->company.'</td></tr>';

		// Civility
		print '<tr><td>'.$langs->trans("UserTitle").'</td><td class="valeur">'.$object->getCivilityLabel().'&nbsp;</td>';
		print '</tr>';

		// Name
		print '<tr><td>'.$langs->trans("Lastname").'</td><td class="valeur">'.$object->lastname.'&nbsp;</td>';
		print '</tr>';

		// Firstname
		print '<tr><td>'.$langs->trans("Firstname").'</td><td class="valeur">'.$object->firstname.'&nbsp;</td></tr>';

		print '</table>';

		print '<br>';
	}

	print load_fiche_titre($langs->trans("Sms"), '', 'phone.png@ovh');

	// Cree l'objet formulaire mail
	include_once DOL_DOCUMENT_ROOT.'/core/class/html.formsms.class.php';
	$formsms = new FormSms($db);
	$formsms->fromtype = 'user';
	$formsms->fromid   = $user->id;
	$formsms->fromname = $user->getFullName($langs);
	$formsms->fromsms = $user->user_mobile;
	$formsms->withfrom=(GETPOST('fromsms')?GETPOST('fromsms'):1);
	$formsms->withfromreadonly=0;
	$formsms->withto=(GETPOST("sendto")?GETPOST("sendto"):($object->phone_mobile?$object->phone_mobile:1));
	$formsms->withbody=1;
	$formsms->withcancel=0;
	// Array of substitutions
	$formsms->substit['__MEMBERREF__']=$object->ref;
	// Array of complementary parameters
	$formsms->param['action']='send';
	$formsms->param['models']='';
	$formsms->param['id']=$object->id;
	$formsms->param['returnurl']=$_SERVER["PHP_SELF"].'?id='.$object->id;

	if (ovhFormSmsHasTemplates()) {	// Combo list of templates, only if supported by the version of Dolibarr
		$formsms->withtemplates = 'member';
		$formsms->substit = array_merge(ovhGetSmsSubstitutionArray($object), $formsms->substit);
	}

	$formsms->show_form('', 0);

	print dol_get_fiche_end();

	print '<div class="center">';
	print '<input class="button" type="submit" name="sendmail" value="'.dol_escape_htmltag($langs->trans("SendSms")).'">';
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
