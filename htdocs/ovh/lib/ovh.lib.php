<?php
/* Copyright (C) 2010-2011 Laurent Destailleur  <eldy@users.sourceforge.net>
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
 * or see http://www.gnu.org/
 */

/**
 *	\file			htdocs/ovh/lib/ovh.lib.php
 *  \brief			Library of admin functions for OVH module
 *  \version		$Id: ovh.lib.php,v 1.1 2011/03/05 17:35:16 eldy Exp $
 */



/**
 *  Define head array for tabs of ovh tools setup pages
 *
 *  @return			Array of head
 */
function ovhadmin_prepare_head()
{
	global $langs, $conf, $user;
	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/ovh/admin/ovh_setup.php", 1);
	$head[$h][1] = $langs->trans("Authentication");
	$head[$h][2] = 'common';
	$h++;

	/*$head[$h][0] = dol_buildpath("/ovh/admin/ovh_listinfoserver.php",1);
	$head[$h][1] = $langs->trans("OvhDedicated");
	$head[$h][2] = 'listservers';
	$h++;*/

	$head[$h][0] = dol_buildpath("/ovh/admin/ovh_importinvoice.php", 1);
	$head[$h][1] = $langs->trans("OvhGetInvoices");
	$head[$h][2] = 'getinvoices';
	$h++;

	$head[$h][0] = dol_buildpath("/ovh/admin/ovh_click2dial.php", 1);
	$head[$h][1] = $langs->trans("Click2Dial");
	$head[$h][2] = 'click2dial';
	$h++;

	$head[$h][0] = dol_buildpath("/ovh/admin/ovh_sms_setup.php", 1);
	$head[$h][1] = $langs->trans("Sms");
	$head[$h][2] = 'sms';
	$h++;

	$head[$h][0] = dol_buildpath("/ovh/admin/ovh_other.php", 1);
	$head[$h][1] = $langs->trans("Other");
	$head[$h][2] = 'other';
	$h++;

	$head[$h][0] = 'about.php';
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'tababout';
	$h++;

	return $head;
}


/**
 *  Define head array for tabs of ovh tools setup pages
 *
 *  @return			Array of head
 */
function ovhsysadmin_prepare_head()
{
	global $langs, $conf, $user;
	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/ovh/ovh_listinfoserver.php", 1).'?mode=publiccloud';
	$head[$h][1] = $langs->trans("OvhPublicCloud");
	$head[$h][2] = 'publiccloud';
	$h++;

	$head[$h][0] = dol_buildpath("/ovh/ovh_listinfoserver.php", 1).'?mode=dedicated';
	$head[$h][1] = $langs->trans("OvhDedicated");
	$head[$h][2] = 'dedicated';
	$h++;

	return $head;
}


/**
 *  Return the array of substitution variables for the text of a SMS
 *
 *  @param	?CommonObject	$object		Object used for the substitution variables, or null
 *  @return	array<string,string>		Array of substitution variables
 */
function ovhGetSmsSubstitutionArray($object)
{
	global $langs;

	$substitutionarray = getCommonSubstitutionArray($langs, 0, null, $object);
	complete_substitutions_array($substitutionarray, $langs, $object);

	return $substitutionarray;
}

/**
 *  Return if the FormSms class of Dolibarr can show the combo list of templates itself (property withtemplates)
 *
 *  @return	bool		True if FormSms supports the templates, false if not (no combo list is shown)
 */
function ovhFormSmsHasTemplates()
{
	include_once DOL_DOCUMENT_ROOT.'/core/class/html.formsms.class.php';

	return property_exists('FormSms', 'withtemplates');
}
