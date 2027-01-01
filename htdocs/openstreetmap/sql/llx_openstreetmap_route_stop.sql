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
-- Stops of a route (llx_openstreetmap_route), in their order.
-- ===================================================================

CREATE TABLE llx_openstreetmap_route_stop (
	rowid INTEGER NOT NULL AUTO_INCREMENT PRIMARY KEY,
	fk_route integer NOT NULL,
	position integer DEFAULT 0 NOT NULL,
	type_object varchar(16) NOT NULL,	-- 'thirdparty', 'contact', 'member' or 'address'
	fk_object integer,					-- id of the third party, contact or member (NULL for an address)
	label varchar(255),
	address varchar(255),
	latitude double NOT NULL,
	longitude double NOT NULL,
	leg_distance double,				-- meters from the previous place, as computed when saved
	leg_duration double					-- seconds from the previous place
) ENGINE=InnoDB;
