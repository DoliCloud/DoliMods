<?php
/* Copyright (C) 2007-2011 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2010      Jean-François FERRY  <jfefe@aternatik.fr>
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
 *
 * https://www.ovh.com/fr/soapi-to-apiv6-migration/
 */

/**
 *   	\file       htdocs/ovh/admin/ovh_sms_setup.php
 *		\ingroup    ovh
 *		\brief      Setup of SMS of module OVH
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
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");
/**
 * @var Translate $langs
 * @var Conf $conf
 */

require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
dol_include_once("/ovh/class/ovhsms.class.php");
dol_include_once("/ovh/lib/ovh.lib.php");
require_once NUSOAP_PATH.'/nusoap.php';     // Include SOAP

dol_include_once('/ovh/class/doliovhapi.class.php');


// Load traductions files requiredby by page
$langs->loadLangs(array("admin", "companies", "ovh@ovh", "sms"));

if (!$user->admin) {
	accessforbidden();
}

// Get parameters
$action=GETPOST('action', 'aZ09');

// Protection if external user
if ($user->socid > 0) {
	//accessforbidden();
}

$substitutionarrayfortest=array(
'__ID__' => 'TESTIdRecord',
'__LASTNAME__' => 'TESTLastname',
'__FIRSTNAME__' => 'TESTFirstname'
);


// Activate error interceptions
if (getDolGlobalString('MAIN_ENABLE_EXCEPTION')) {
	/**
	 * @param $code string code
	 * @param $message string message
	 * @param $fichier string filename
	 * @param $ligne string line number
	 * @param $contexte string context
	 * @return void
	 * @throws Exception
	 */
	function traitementErreur($code, $message, $fichier, $ligne, $contexte)
	{
		if (error_reporting() & $code) {
			throw new Exception($message, $code);
		}
	}
	set_error_handler('traitementErreur');
}

$endpoint = getDolGlobalString('OVH_ENDPOINT', 'ovh-eu');    // Can be "soyoustart-eu" or "kimsufi-eu"


/*
 * Actions
 */

if ($action == 'setvalue' && $user->admin) {
	//$result=dolibarr_set_const($db, "PAYBOX_IBS_DEVISE",$_POST["PAYBOX_IBS_DEVISE"],'chaine',0,'',$conf->entity);
	$result=dolibarr_set_const($db, "OVHSMS_NICK", GETPOST("OVHSMS_NICK"), 'chaine', 0, '', $conf->entity);
	$result=dolibarr_set_const($db, "OVHSMS_PASS", GETPOST("OVHSMS_PASS", 'none'), 'chaine', 0, '', $conf->entity);
	$result=dolibarr_set_const($db, "OVHSMS_SOAPURL", GETPOST("OVHSMS_SOAPURL"), 'chaine', 0, '', $conf->entity);


	if ($result >= 0) {
		$mesg='<div class="ok">'.$langs->trans("SetupSaved").'</div>';
	} else {
		dol_print_error($db);
	}
}



if ($action == 'setvalue_account' && $user->admin) {
	$result=dolibarr_set_const($db, "OVHSMS_ACCOUNT", trim(GETPOST("OVHSMS_ACCOUNT")), 'chaine', 0, '', $conf->entity);

	if ($result >= 0) {
		$mesg='<div class="ok">'.$langs->trans("SetupSaved").'</div>';
	} else {
		dol_print_error($db);
	}
}

// Click on the button to apply a template (FormSms->withtemplates): no sending, FormSms replaces the SMS text by the content of the template
if (GETPOST('modelselected', 'alpha')) {
	$action = 'testsms';
}

/* Envoi d'un SMS */
if ($action == 'send' && ! GETPOST('cancel')) {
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

	// Create form object
	include_once DOL_DOCUMENT_ROOT.'/core/class/html.formsms.class.php';
	$formsms = new FormSms($db);

	if (empty($body)) {
		$mesg='<div class="error">'.$langs->trans("ErrorFieldRequired", $langs->transnoentities("Message")).'</div>';
		$action='testsms';
		$error++;
	}
	if (empty($smsfrom) || ! str_replace('+', '', $smsfrom)) {
		$mesg='<div class="error">'.$langs->trans("ErrorFieldRequired", $langs->transnoentities("SmsFrom")).'</div>';
		$action='testsms';
		$error++;
	}
	if (empty($sendto) || ! str_replace('+', '', $sendto)) {
		$mesg='<div class="error">'.$langs->trans("ErrorFieldRequired", $langs->transnoentities("SmsTo")).'</div>';
		$action='testsms';
		$error++;
	}
	if (! $error) {
		// Make substitutions into message
		$substitutionarrayfortest['__PHONEFROM__']=$smsfrom;
		$substitutionarrayfortest['__PHONETO__']=$sendto;
		complete_substitutions_array($substitutionarrayfortest, $langs);
		$body=make_substitutions($body, $substitutionarrayfortest);

		require_once DOL_DOCUMENT_ROOT."/core/class/CSMSFile.class.php";

		try {
			$smsfile = new CSMSFile($sendto, $smsfrom, $body, $deliveryreceipt, $deferred, $priority, $class);  // This define OvhSms->login, pass, session and account

			$smsfile->nostop = (bool) GETPOST('disablestop', 'int');
			$smsfile->socid = 0;
			$smsfile->contact_id = 0;
			$smsfile->fk_project = 0;

			$result = $smsfile->sendfile(); // This send SMS

			if ($result > 0) {	// Old versions of Dolibarr return -1 on error
				setEventMessages($langs->trans("SmsSuccessfulySent", $smsfrom, $sendto), null, 'mesgs');
				if (!empty($smsfile->errors)) {
					setEventMessages('', $smsfile->errors, 'warnings');	// Some receivers were rejected
				}
			} else {
				setEventMessages($langs->trans("ResultKo").'<br>'.$smsfile->error, null, 'errors');
			}
		} catch (Exception $e) {
			setEventMessages($e->getMessage(), null, 'errors');
		}

		$action='';
	}
}





/*
 * View
 */

$WS_DOL_URL = getDolGlobalString('OVHSMS_SOAPURL');
dol_syslog("Will use URL=".$WS_DOL_URL, LOG_DEBUG);

$smsAccount = getDolGlobalString('OVHSMS_ACCOUNT');

llxHeader('', $langs->trans('OvhSmsSetup'), '', '');

$linkback='<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.img_picto($langs->trans("BackToModuleList"), 'fa-arrow-left', 'class="pictofixedwidth"').'<span class="hideonsmartphone">'.$langs->trans("BackToModuleList").'</span></a>';

print_fiche_titre($langs->trans("OvhSmsSetup"), $linkback, 'setup');

$head=ovhadmin_prepare_head();

if (getDolGlobalString('OVH_OLDAPI') && (!getDolGlobalString('OVHSMS_NICK') || empty($WS_DOL_URL))) {
	echo '<div class="warning">'.$langs->trans("OvhSmsNotConfigured").'</div>';
} else {
	dol_htmloutput_mesg(empty($mesg) ? '' : $mesg);

	// Formulaire d'ajout de compte SMS qui sera valable pour tout Dolibarr
	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="setvalue_account">';

	print dol_get_fiche_head($head, 'sms', $langs->trans("Ovh"), -1);

	if (!getDolGlobalString('OVH_OLDAPI') && (!getDolGlobalString('OVHAPPKEY') || !getDolGlobalString('OVHAPPSECRET') || !getDolGlobalString('OVHCONSUMERKEY'))) {
		echo '<div class="warning">'.$langs->trans("OvhAuthenticationPartNotConfigured").'</div>';
	}

	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';

	print '<tr class="liste_titre">';
	print '<td>'.$langs->trans("Parameter").'</td>';
	print '<td>'.$langs->trans("Value").'</td>';
	print '<td>&nbsp;</td>';
	print "</tr>\n";

	print '<tr class="oddeven"><td class="fieldrequired">';
	print $langs->trans("OvhSmsLabelAccount").'</td><td>';
	print '<input type="text" name="OVHSMS_ACCOUNT" value="'.dol_escape_htmltag($smsAccount).'">';
	print '<br><span class="opacitymedium">'.$langs->trans("Example").': sms-aa123-1</span>';
	print '<td><a href="ovh_smsrecap.php" target="_blank">'.$langs->trans("ListOfSmsAccountsForNH").'</a>';
	print '</td></tr>';

	print '</table>';
	print '</div>';

	print '<div class="center"><input type="submit" class="button" value="'.$langs->trans("Modify").'"></div>';

	print dol_get_fiche_end();

	print '</form>';



	if ($action != 'testsms') {
		print '<br>';
		if (! empty($smsAccount)) {
			print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?action=testsms&token='.newToken().'">'.$langs->trans("DoTestSend").'</a>';
		} else {
			print '<a class="butActionRefused" href="#">'.$langs->trans("DoTestSend").'</a>';
		}
	} else {
		print '<br>';

		print_fiche_titre($langs->trans("Sms"));

		// Cree l'objet formulaire mail
		include_once DOL_DOCUMENT_ROOT.'/core/class/html.formsms.class.php';
		$formsms = new FormSms($db);
		$formsms->fromtype = 'user';
		$formsms->fromid   = $user->id;
		$formsms->fromname = $user->getFullName($langs);
		$formsms->fromsms = $user->user_mobile;
		$formsms->withfrom=(GETPOST('fromsms')?GETPOST('fromsms'):1);
		$formsms->withfromreadonly=0;
		$formsms->withto=(GETPOST("sendto")?GETPOST("sendto"):($user->user_mobile?$user->user_mobile:1));
		$formsms->withbody=$langs->trans("SmsTestMessage");
		$formsms->withcancel=1;
		// Tableau des substitutions
		$formsms->substit=$substitutionarrayfortest;
		// Array of complementary parameters of the form
		$formsms->param['action']='send';
		$formsms->param['models']='body';
		$formsms->param['id']=0;
		$formsms->param['returnurl']=$_SERVER["PHP_SELF"];

		if (ovhFormSmsHasTemplates()) {	// Combo list of templates, only if supported by the version of Dolibarr
			$formsms->withtemplates = 'thirdparty';
			$formsms->substit = array_merge(ovhGetSmsSubstitutionArray(null), $formsms->substit);
		}

		$formsms->show_form();

		print '<br>';
	}

	print '<br><br>';

	/*
	if ($action=='testsms')
	{
		// Cree l'objet formulaire mail
		include_once(DOL_DOCUMENT_ROOT.'/core/class/html.formsms.class.php');
		$formsms = new FormSms($db);
		$formsms->fromtype = 'user';
		$formsms->fromid   = $user->id;
		$formsms->fromname = $user->getFullName($langs);
		$formsms->fromsms = $user->user_mobile;
		$formsms->withfrom=1;
		$formsms->withfromreadonly=0;
		$formsms->withto=empty($_POST["sendto"])?1:$_POST["sendto"];
		$formsms->withbody=1;
		$formsms->withcancel=1;
		// Array of substitutions
		$formsms->substit['__REF__']=$object->ref;
		// Array of complementary parameters
		$formsms->param['action']=$action;
		$formsms->param['models']=$modelmail;
		$formsms->param['facid']=$object->id;
		$formsms->param['returnurl']=$_SERVER["PHP_SELF"].'?id='.$object->id;

		$formsms->show_form();

		print '<br>';
	}
	*/
}


llxFooter();

$db->close();
