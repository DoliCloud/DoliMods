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
 * or see http://www.gnu.org/
 */

/**
 * \defgroup   skincoloreditor     Module SkinColorEditor
 * \brief      Module to edit and personalized colors of eldy skin.
 */

/**
 * \file       htdocs/skincoloreditor/core/modules/modSkinColorEditor.class.php
 * \ingroup    skincoloreditor
 * \brief      Description and activation file for module SkinColorEditor
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';

/**
 * Description and activation class for module SkinColorEditor.
 */
class modSkinColorEditor extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions.
	 *
	 * @param DoliDB $db Database handler.
	 */
	public function __construct($db)
	{
		$this->db = $db;

		// Id for module (must be unique).
		$this->numero = 101880;
		$this->rights_class = 'skincoloreditor';
		$this->family = 'other';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'Module to edit and personalized colors of skin eldy';
		$this->descriptionlong = 'Module to edit and personalized colors of skin eldy';
		$this->editor_name = 'DoliCloud';
		$this->editor_url = 'https://www.dolicloud.com?origin=dolimods';
		$this->version = '3.4.2_deprecated';
		$this->const_name = 'MAIN_MODULE_'.dol_strtoupper($this->name);
		$this->picto = 'skincoloreditor@skincoloreditor';

		// This module only provides setup pages and a tab on user cards.
		$this->module_parts = array(
			'triggers' => 0,
			'login' => 0,
			'substitutions' => 0,
			'menus' => 0,
			'tpl' => 0,
			'barcode' => 0,
			'models' => 0,
			'printing' => 0,
			'theme' => 0,
			'css' => array(),
			'js' => array(),
			'hooks' => array(),
			'moduleforexternal' => 0,
		);

		$this->dirs = array();
		$this->config_page_url = array('quickeditor.php@skincoloreditor');
		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('skincoloreditor@skincoloreditor');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(18, 0, -4);
		$this->need_javascript_ajax = 0;
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		$this->const = array(
			0 => array('SKINCOLOREDITOR_TRANSIFEX_PROJECT', 'chaine', 'dolicloud/dolimods', 'The Transifex project (organisation/project) where translations of this module are hosted', 0, 'allentities', 1),
		);

		$this->tabs = array(
			0 => array('data' => 'user:+tabskincoloreditors:ColorEditor:skincoloreditor@skincoloreditor:1:/skincoloreditor/usercolors.php?id=__ID__'),
		);
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Function called when module is enabled.
	 *
	 * @param string $options Options when enabling module ('', 'noboxes').
	 * @return int 1 if OK, 0 if KO.
	 */
	public function init($options = '')
	{
		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 * Function called when module is disabled.
	 *
	 * @param string $options Options when disabling module ('', 'noboxes').
	 * @return int 1 if OK, 0 if KO.
	 */
	public function remove($options = '')
	{
		$sqlDeletePersonalization = 'DELETE FROM '.$this->db->prefix().'const';
		$sqlDeletePersonalization .= ' WHERE '.$this->db->decrypt('name')." = '".$this->db->escape('THEME_ELDY_ENABLE_PERSONALIZED')."'";
		$sql = array($sqlDeletePersonalization);

		return $this->_remove($sql, $options);
	}
}
