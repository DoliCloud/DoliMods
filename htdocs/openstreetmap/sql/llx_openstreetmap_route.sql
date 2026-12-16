-- ===================================================================
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program. If not, see <http://www.gnu.org/licenses/>.
--
-- Routes with several stops saved from the map of all objects (maps_all.php), see class/openstreetmaproute.class.php.
-- A route is private to its author, or shared with all users who can see the maps.
-- ===================================================================

CREATE TABLE llx_openstreetmap_route (
	rowid INTEGER NOT NULL AUTO_INCREMENT PRIMARY KEY,
	entity INTEGER DEFAULT 1 NOT NULL,	-- multicompany id
	label varchar(255) NOT NULL,
	shared smallint DEFAULT 0 NOT NULL,	-- 0=only the author, 1=all users who can see the maps
	start_type varchar(16),				-- 'company', 'device' or 'address'
	start_label varchar(255),
	start_lat double,
	start_lon double,
	end_type varchar(16),				-- 'last' (last stop), 'start' (round trip) or 'address'
	end_label varchar(255),
	end_lat double,
	end_lon double,
	distance double,					-- meters, as computed when saved
	duration double,					-- seconds, as computed when saved
	geometry mediumtext,				-- line of the route (encoded polyline, precision 5)
	note text,
	date_creation datetime NOT NULL,
	fk_user_creat integer NOT NULL,
	fk_user_modif integer,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
