
CREATE TABLE `crawlers_optimizer_browse` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `label` varchar(125) NOT NULL,
  `active` tinyint(4) DEFAULT 0,
  `type` varchar(50) NOT NULL DEFAULT 'default',
  `content` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `crawlers_optimizer_schema` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `label` varchar(125) NOT NULL,
  `active` tinyint(4) DEFAULT 0,
  `content` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `crawlers_optimizer_browse`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `crawlers_optimizer_schema`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `crawlers_optimizer_browse`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `crawlers_optimizer_schema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

INSERT INTO crawlers_optimizer_browse VALUES("1","author","Browse by Authors","1","values","{\"property\":\"dcterms:creator\",\"sort_by\":\"\",\"sort_order\":\"asc\"}"),
("2","dateissued","Browse by Date Issued","1","default","{\"property\":\"\",\"sort_by\":\"numeric:timestamp:23\",\"sort_order\":\"asc\"}"),
("3","subject","Browse by Subject","1","values","{\"property\":\"dcterms:subject\",\"sort_by\":\"\",\"sort_order\":\"asc\"}"),
("4","title","Browse by Titles","1","default","{\"property\":\"\",\"sort_by\":\"\",\"sort_order\":\"asc\"}");
  
COMMIT;