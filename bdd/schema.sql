-- Castellane Auto | MySQL 8 | Importer dans une base vide uniquement.

SET NAMES utf8mb4;

CREATE TABLE `admin` (
  `id_admin` int UNSIGNED NOT NULL,
  `nom_admin` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `prenom_admin` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `identifiant_admin` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email_admin` varchar(254) COLLATE utf8mb4_general_ci NOT NULL,
  `mot_de_passe_admin` varchar(255) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `eleve` (
  `id_eleve` int UNSIGNED NOT NULL,
  `nom_eleve` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `prenom_eleve` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `identifiant_eleve` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `mot_de_passe_eleve` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `date_naissance_eleve` date NOT NULL,
  `email_eleve` varchar(254) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `telephone_eleve` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `adresse_eleve` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `code_postal_eleve` varchar(10) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ville_eleve` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `date_code_eleve` date DEFAULT NULL,
  `date_permis_eleve` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `lecon` (
  `id_lecon` int UNSIGNED NOT NULL,
  `date_heure_debut` datetime NOT NULL,
  `duree_minutes` smallint UNSIGNED NOT NULL DEFAULT '60',
  `id_moniteur` int UNSIGNED NOT NULL,
  `id_eleve` int UNSIGNED NOT NULL,
  `id_voiture` int UNSIGNED NOT NULL,
  `statut` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'planifiee',
  `commentaire` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `message_contact` (
  `id_message` int UNSIGNED NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_general_ci NOT NULL,
  `message` text COLLATE utf8mb4_general_ci NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `modele` (
  `id_modele` int UNSIGNED NOT NULL,
  `nom_modele` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `cylindree` smallint UNSIGNED DEFAULT NULL COMMENT 'Cylindree en cm3',
  `puissance` smallint UNSIGNED DEFAULT NULL COMMENT 'Puissance en chevaux',
  `carburant` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `transmission` varchar(30) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `moniteur` (
  `id_moniteur` int UNSIGNED NOT NULL,
  `nom_moniteur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `prenom_moniteur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `date_embauche_moniteur` date NOT NULL,
  `identifiant_moniteur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email_moniteur` varchar(254) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `telephone_moniteur` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mot_de_passe_moniteur` varchar(255) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `voiture` (
  `id_voiture` int UNSIGNED NOT NULL,
  `immatriculation` varchar(15) COLLATE utf8mb4_general_ci NOT NULL,
  `date_achat` date NOT NULL,
  `kilometrage` int UNSIGNED NOT NULL DEFAULT '0',
  `id_modele` int UNSIGNED NOT NULL,
  `statut` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'disponible'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `uq_admin_identifiant` (`identifiant_admin`),
  ADD UNIQUE KEY `uq_admin_email` (`email_admin`);

ALTER TABLE `eleve`
  ADD PRIMARY KEY (`id_eleve`),
  ADD UNIQUE KEY `uq_eleve_identifiant` (`identifiant_eleve`);

ALTER TABLE `lecon`
  ADD PRIMARY KEY (`id_lecon`),
  ADD KEY `idx_lecon_date` (`date_heure_debut`),
  ADD KEY `idx_lecon_moniteur_date` (`id_moniteur`,`date_heure_debut`),
  ADD KEY `idx_lecon_eleve_date` (`id_eleve`,`date_heure_debut`),
  ADD KEY `idx_lecon_voiture_date` (`id_voiture`,`date_heure_debut`);

ALTER TABLE `message_contact`
  ADD PRIMARY KEY (`id_message`);

ALTER TABLE `modele`
  ADD PRIMARY KEY (`id_modele`),
  ADD UNIQUE KEY `uq_modele_nom` (`nom_modele`);

ALTER TABLE `moniteur`
  ADD PRIMARY KEY (`id_moniteur`),
  ADD UNIQUE KEY `uq_moniteur_identifiant` (`identifiant_moniteur`);

ALTER TABLE `voiture`
  ADD PRIMARY KEY (`id_voiture`),
  ADD UNIQUE KEY `uq_voiture_immatriculation` (`immatriculation`),
  ADD KEY `idx_voiture_modele` (`id_modele`);

ALTER TABLE `admin`
  MODIFY `id_admin` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `eleve`
  MODIFY `id_eleve` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `lecon`
  MODIFY `id_lecon` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `message_contact`
  MODIFY `id_message` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `modele`
  MODIFY `id_modele` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `moniteur`
  MODIFY `id_moniteur` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `voiture`
  MODIFY `id_voiture` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `lecon`
  ADD CONSTRAINT `fk_lecon_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_lecon_moniteur` FOREIGN KEY (`id_moniteur`) REFERENCES `moniteur` (`id_moniteur`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_lecon_voiture` FOREIGN KEY (`id_voiture`) REFERENCES `voiture` (`id_voiture`) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE `voiture`
  ADD CONSTRAINT `fk_voiture_modele` FOREIGN KEY (`id_modele`) REFERENCES `modele` (`id_modele`) ON DELETE RESTRICT ON UPDATE RESTRICT;

CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_planning_lecons`  AS SELECT `l`.`id_lecon` AS `id_lecon`, `l`.`date_heure_debut` AS `date_heure_debut`, (`l`.`date_heure_debut` + interval `l`.`duree_minutes` minute) AS `date_heure_fin`, `l`.`duree_minutes` AS `duree_minutes`, `l`.`statut` AS `statut`, `l`.`commentaire` AS `commentaire`, `m`.`id_moniteur` AS `id_moniteur`, concat(`m`.`prenom_moniteur`,' ',`m`.`nom_moniteur`) AS `moniteur`, `e`.`id_eleve` AS `id_eleve`, concat(`e`.`prenom_eleve`,' ',`e`.`nom_eleve`) AS `eleve`, `v`.`id_voiture` AS `id_voiture`, `v`.`immatriculation` AS `immatriculation`, `v`.`statut` AS `statut_voiture`, `mo`.`id_modele` AS `id_modele`, `mo`.`nom_modele` AS `nom_modele` FROM ((((`lecon` `l` join `moniteur` `m` on((`m`.`id_moniteur` = `l`.`id_moniteur`))) join `eleve` `e` on((`e`.`id_eleve` = `l`.`id_eleve`))) join `voiture` `v` on((`v`.`id_voiture` = `l`.`id_voiture`))) join `modele` `mo` on((`mo`.`id_modele` = `v`.`id_modele`)))  ;

DELIMITER $$
CREATE TRIGGER `trg_lecon_before_insert` BEFORE INSERT ON `lecon` FOR EACH ROW BEGIN
 IF NEW.statut = 'planifiee' THEN
   IF EXISTS (SELECT 1 FROM voiture v WHERE v.id_voiture=NEW.id_voiture AND v.statut='entretien') THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ce vehicule est en entretien.';
   END IF;
 END IF;
 IF NEW.statut <> 'annulee' THEN
   IF EXISTS (
     SELECT 1 FROM lecon l WHERE l.id_moniteur=NEW.id_moniteur
       
       AND l.statut <> 'annulee'
       AND l.date_heure_debut < TIMESTAMPADD(MINUTE,NEW.duree_minutes,NEW.date_heure_debut)
       AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut) > NEW.date_heure_debut
   ) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Moniteur deja occupe sur ce creneau.';
   END IF;
   IF EXISTS (
     SELECT 1 FROM lecon l WHERE l.id_eleve=NEW.id_eleve
       
       AND l.statut <> 'annulee'
       AND l.date_heure_debut < TIMESTAMPADD(MINUTE,NEW.duree_minutes,NEW.date_heure_debut)
       AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut) > NEW.date_heure_debut
   ) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Eleve deja occupe sur ce creneau.';
   END IF;
   IF EXISTS (
     SELECT 1 FROM lecon l WHERE l.id_voiture=NEW.id_voiture
       
       AND l.statut <> 'annulee'
       AND l.date_heure_debut < TIMESTAMPADD(MINUTE,NEW.duree_minutes,NEW.date_heure_debut)
       AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut) > NEW.date_heure_debut
   ) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Vehicule deja occupe sur ce creneau.';
   END IF;
 END IF;
END
$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER `trg_lecon_before_update` BEFORE UPDATE ON `lecon` FOR EACH ROW BEGIN
 IF NEW.statut = 'planifiee' AND (NEW.id_voiture <> OLD.id_voiture OR NEW.date_heure_debut <> OLD.date_heure_debut OR NEW.duree_minutes <> OLD.duree_minutes OR OLD.statut <> 'planifiee') THEN
   IF EXISTS (SELECT 1 FROM voiture v WHERE v.id_voiture=NEW.id_voiture AND v.statut='entretien') THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ce vehicule est en entretien.';
   END IF;
 END IF;
 IF NEW.statut <> 'annulee' THEN
   IF EXISTS (
     SELECT 1 FROM lecon l WHERE l.id_moniteur=NEW.id_moniteur
       AND l.id_lecon <> OLD.id_lecon
       AND l.statut <> 'annulee'
       AND l.date_heure_debut < TIMESTAMPADD(MINUTE,NEW.duree_minutes,NEW.date_heure_debut)
       AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut) > NEW.date_heure_debut
   ) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Moniteur deja occupe sur ce creneau.';
   END IF;
   IF EXISTS (
     SELECT 1 FROM lecon l WHERE l.id_eleve=NEW.id_eleve
       AND l.id_lecon <> OLD.id_lecon
       AND l.statut <> 'annulee'
       AND l.date_heure_debut < TIMESTAMPADD(MINUTE,NEW.duree_minutes,NEW.date_heure_debut)
       AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut) > NEW.date_heure_debut
   ) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Eleve deja occupe sur ce creneau.';
   END IF;
   IF EXISTS (
     SELECT 1 FROM lecon l WHERE l.id_voiture=NEW.id_voiture
       AND l.id_lecon <> OLD.id_lecon
       AND l.statut <> 'annulee'
       AND l.date_heure_debut < TIMESTAMPADD(MINUTE,NEW.duree_minutes,NEW.date_heure_debut)
       AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut) > NEW.date_heure_debut
   ) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Vehicule deja occupe sur ce creneau.';
   END IF;
 END IF;
END
$$
DELIMITER ;