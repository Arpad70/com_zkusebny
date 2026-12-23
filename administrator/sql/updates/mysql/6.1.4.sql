-- 6.1.4: created_at a updated_at v UTC jako ostatní časové sloupce.
-- Sloupce TIMESTAMP se plnily databázovým časem v pásmu připojení (systémové pásmo
-- serveru), zatímco komponenta zapisuje časy v UTC. Převod na DATETIME proběhne
-- v pásmu UTC, takže i stávající hodnoty se uloží v UTC. Čas nově nastavuje PHP.

SET time_zone = '+00:00';

ALTER TABLE `#__zkusebny_reservations`
  MODIFY `created_at` datetime NULL DEFAULT NULL,
  MODIFY `updated_at` datetime NULL DEFAULT NULL;

ALTER TABLE `#__zkusebny_push`
  MODIFY `created_at` datetime NULL DEFAULT NULL,
  MODIFY `updated_at` datetime NULL DEFAULT NULL;

SET time_zone = @@global.time_zone;
