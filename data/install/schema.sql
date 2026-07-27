
CREATE TABLE `site_addon_browse` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `label` varchar(125) NOT NULL,
  `active` tinyint(4) DEFAULT 0,
  `type` varchar(50) NOT NULL DEFAULT 'default',
  `content` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `site_addon_schema` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `label` varchar(125) NOT NULL,
  `active` tinyint(4) DEFAULT 0,
  `content` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `site_addon_myroutes` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `active` tinyint(4) DEFAULT 0,
  `type` varchar(50) NOT NULL DEFAULT 'default',
  `content` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `site_addon_browse`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `site_addon_schema`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `site_addon_browse`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `site_addon_schema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `site_addon_myroutes`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `site_addon_myroutes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

INSERT INTO site_addon_browse VALUES("1","author","Browse by Authors","1","values","{\"property\":\"dcterms:creator\",\"sort_by\":\"\",\"sort_order\":\"asc\"}"),
("2","dateissued","Browse by Date Issued","1","default","{\"property\":\"\",\"sort_by\":\"numeric:timestamp:23\",\"sort_order\":\"asc\"}"),
("3","subject","Browse by Subject","1","values","{\"property\":\"dcterms:subject\",\"sort_by\":\"\",\"sort_order\":\"asc\"}"),
("4","title","Browse by Titles","1","default","{\"property\":\"\",\"sort_by\":\"\",\"sort_order\":\"asc\"}");

INSERT INTO `site_addon_myroutes` (`id`, `name`, `active`, `type`, `content`) VALUES
(1, 'browse', 1, 'browses', NULL),
(2, 'bitstream', 1, 'redirectbyprop', '{\"status\":\"301\",\"property\":\"dcterms:isReferencedBy\",\"patern\":\"\\/^(bitstream\\\\\\/[^\\\\\\/]+\\\\\\/\\\\d+\\\\\\/\\\\d+\\\\\\/[^\\\\\\/]+\\\\.(pdf|doc|docx|xls|xlsx|txt|html))\\/i\"}'),
(3, 'handle', 1, 'redirectbyprop', '{\"status\":\"301\",\"property\":\"dcterms:isReferencedBy\",\"patern\":\"\\/^(handle\\\\\\/[^\\\\\\/]+\\\\\\/[^\\\\\\/]+)\\/i\"}');

COMMIT;