<?php
/* Copyright (C) 2012 Laurent Destailleur  <eldy@users.sourceforge.net>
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
 *	    \file       htdocs/externalbackup/admin/externalbackup.php
 *      \ingroup    externalbackup
 *      \brief      Page to setup module externalbackup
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
require_once DOL_DOCUMENT_ROOT."/core/lib/files.lib.php";
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formadmin.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';

$error = 0;

if (!$user->admin) accessforbidden();

$langs->load("admin");
$langs->load("other");
$langs->load("errors");
$langs->load("externalbackup@externalbackup");

$action = GETPOST("action");
$actionsave = GETPOST("save");



/*
 * Actions
 */

if (preg_match('/^set/', $action)) {
	// This is to force to add a new param after css urls to force new file loading
	// This set must be done before calling llxHeader().
	$_SESSION['dol_resetcache']=dol_print_date(dol_now(), 'dayhourlog');
}

if ($action == 'set') {
	$name = "EXTERNAL_BACKUP_RCLONE_PATH";
	$value = GETPOST("EXTERNAL_BACKUP_RCLONE_PATH");
	$res1 = dolibarr_set_const($db, $name, $value, 'chaine', 0, '', $conf->entity);

	$name = "EXTERNAL_BACKUP_RCLONE_CONF_PATH";
	$value = GETPOST("EXTERNAL_BACKUP_RCLONE_CONF_PATH");
	$res2 = dolibarr_set_const($db, $name, $value, 'chaine', 0, '', $conf->entity);

	$name = "EXTERNAL_BACKUP_RCLONE_TARGET";
	$value = GETPOST("EXTERNAL_BACKUP_RCLONE_TARGET");
	$res3 = dolibarr_set_const($db, $name, $value, 'chaine', 0, '', $conf->entity);

	if (! $res1 > 0 || ! $res2 > 0 || ! $res3 > 0) $error++;
	if (! $error) {
		$mesg = "<font class=\"ok\">".$langs->trans("SetupSaved")."</font>";
	} else {
		$mesg = "<font class=\"error\">".$langs->trans("Error")."</font>";
	}
}




/**
 * View
 */

$formother=new FormOther($db);

llxHeader('', 'externalbackup');

$linkback='<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.img_picto($langs->trans("BackToModuleList"), 'fa-arrow-left', 'class="pictofixedwidth"').'<span class="hideonsmartphone">'.$langs->trans("BackToModuleList").'</span></a>';
print_fiche_titre($langs->trans("externalbackupSetup"), $linkback, 'setup');

print '<div class="info">'.$langs->trans("externalbackupDesc").'</div>';
print '<br>';


$head=array();
$h=0;

$head[$h][0] = $_SERVER["PHP_SELF"];
$head[$h][1] = $langs->trans("Setup");
$head[$h][2] = 'tabsetup';
$h++;

$head[$h][0] = 'about.php';
$head[$h][1] = $langs->trans("About");
$head[$h][2] = 'tababout';
$h++;

print '<form name="externalbackupform" action="'.$_SERVER["PHP_SELF"].'" method="POST">';
print '<input type="hidden" name="action" value="set">';
print '<input type="hidden" name="token" value="' . $_SESSION['newtoken'] . '">';

dol_fiche_head($head, 'tabsetup', '', -1);


print '<br>';

print '<table class="noborder">';

print '<tr><td>';
print $langs->trans("EXTERNAL_BACKUP_RCLONE_PATH").'</td><td class="nowraponall"><input type="text" size="60" spellcheck="false" name="EXTERNAL_BACKUP_RCLONE_PATH" value="' . getDolGlobalString('EXTERNAL_BACKUP_RCLONE_PATH').'">';
if (! dol_is_file(getDolGlobalString('EXTERNAL_BACKUP_RCLONE_PATH'))) print ' '.img_warning("ErrorFileNotFound");
print '</td><td>';
print '<span class="opacitymedium">';
print $langs->trans("Example").': /usr/sbin/rclone';
print '</span>';
print '</td></tr>';

print '<tr><td>';
print $langs->trans("EXTERNAL_BACKUP_RCLONE_CONF_PATH").'</td><td class="nowraponall"><input type="text" size="60" spellcheck="false" name="EXTERNAL_BACKUP_RCLONE_CONF_PATH" value="' . getDolGlobalString('EXTERNAL_BACKUP_RCLONE_CONF_PATH').'">';
if (! dol_is_file(getDolGlobalString('EXTERNAL_BACKUP_RCLONE_CONF_PATH'))) print ' '.img_warning($langs->trans("ErrorFileNotFound", getDolGlobalString('EXTERNAL_BACKUP_RCLONE_CONF_PATH')));
print '</td><td>';
print '<span class="opacitymedium">';
print $langs->trans("Example").': /home/backupuser/.rclone.conf';
print '</span>';
print '</td></tr>';

print '<tr><td>';
print $langs->trans("EXTERNAL_BACKUP_RCLONE_TARGET").'</td><td><input type="text" size="20" name="EXTERNAL_BACKUP_RCLONE_TARGET" value="' . getDolGlobalString('EXTERNAL_BACKUP_RCLONE_TARGET').'">';
print '</td><td>';
print '<span class="opacitymedium">';
print $langs->trans("EXTERNAL_BACKUP_RCLONE_TARGETDesc").'<br>';
print $langs->trans("Example").': hubic, googledrive, ...';
print '</span>';
print '</td></tr>';

print '</table>';

dol_fiche_end();

print '<div class="center"><input type="submit" class="button" name="save" value="'.$langs->trans("Save").'"></div>';

print '</form>';

print '<br>';
print '<br>';
print '<br>';

print $langs->trans("ExternalBackupExplanation", $langs->transnoentitiesnoconv("Module2300Name"));

print '<br>TODO';

llxFooter();

if (is_object($db)) $db->close();
