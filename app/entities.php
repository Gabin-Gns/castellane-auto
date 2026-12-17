<?php // ----------------- CONFIGURATION ET VALIDATIONS DES FICHES ----------------- //

/* =========================================================
 * 1. Définition des fiches
 * ========================================================= */

function entities(): array
{
    return [

        /* ---------- Élèves ---------- */
        'eleve' => [
            'title'  => 'Élèves',
            'single' => 'élève',
            'nav'    => 'eleves',
            'pk'     => 'id_eleve',
            'label'  => 'CONCAT(prenom_eleve," ",nom_eleve)',
            'fields' => [
                'nom_eleve'            => ['Nom', 'text', true, 100],
                'prenom_eleve'         => ['Prénom', 'text', true, 100],
                'date_naissance_eleve' => ['Date de naissance', 'date', true],
                'email_eleve'          => ['E-mail', 'email', false, 254],
                'telephone_eleve'      => ['Téléphone', 'tel', false, 20],
                'adresse_eleve'        => ['Adresse', 'text', false, 255],
                'code_postal_eleve'    => ['Code postal', 'text', false, 10],
                'ville_eleve'          => ['Ville', 'text', false, 100],
                'date_code_eleve'      => ['Date du code', 'date', false],
                'date_permis_eleve'    => ['Date du permis', 'date', false],
            ],
        ],

        /* ---------- Moniteurs ---------- */
        'moniteur' => [
            'title'  => 'Moniteurs',
            'single' => 'moniteur',
            'nav'    => 'moniteurs',
            'pk'     => 'id_moniteur',
            'label'  => 'CONCAT(prenom_moniteur," ",nom_moniteur)',
            'fields' => [
                'nom_moniteur'           => ['Nom', 'text', true, 100],
                'prenom_moniteur'        => ['Prénom', 'text', true, 100],
                'date_embauche_moniteur' => ['Date d’embauche', 'date', true],
                'email_moniteur'         => ['E-mail', 'email', false, 254],
                'telephone_moniteur'     => ['Téléphone', 'tel', false, 20],
            ],
        ],

        /* ---------- Véhicules ---------- */
        'voiture' => [
            'title'  => 'Véhicules',
            'single' => 'véhicule',
            'nav'    => 'voitures',
            'pk'     => 'id_voiture',
            'label'  => 'immatriculation',
            'fields' => [
                'immatriculation' => ['Immatriculation', 'text', true, 15],
                'id_modele'       => ['Modèle', 'model', true],
                'date_achat'      => ['Date d’achat', 'date', true],
                'kilometrage'     => ['Kilométrage', 'number', true],
                'statut'          => ['État', 'state', true],
            ],
        ],

        /* ---------- Modèles ---------- */
        'modele' => [
            'title'  => 'Modèles de véhicules',
            'single' => 'modèle',
            'nav'    => 'modeles',
            'pk'     => 'id_modele',
            'label'  => 'nom_modele',
            'fields' => [
                'nom_modele'   => ['Nom du modèle', 'text', true, 100],
                'cylindree'    => ['Cylindrée (cm³)', 'number', false],
                'puissance'    => ['Puissance (ch)', 'number', false],
                'carburant'    => ['Carburant', 'text', true, 30],
                'transmission' => ['Transmission', 'transmission', true],
            ],
        ],
    ];
}

/* =========================================================
 * 2. Validation
 * ========================================================= */

function entity_validation(string $type, array $definition, array $v): array
{
    $errors = [];

    // Contrôles champ par champ
    foreach ($definition['fields'] as $key => $field) {
        [$label, $kind, $required] = $field;
        $value = $v[$key];

        if ($required && $value === '') {
            $errors[] = $label . ' est obligatoire.';
            continue;
        }
        if ($value === '') {
            continue;
        }

        if (isset($field[3]) && mb_strlen($value) > $field[3]) {
            $errors[] = $label . ' est trop long.';
        }

        if ($kind === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse e-mail invalide.';
        }

        if ($kind === 'date' && !valid_date($value)) {
            $errors[] = $label . ' est invalide.';
        }

        // Kilométrage : 0 à 4 294 967 295 ; autres nombres : 1 à 65 535
        if (
            $kind === 'number'
            && (
                !ctype_digit($value)
                || (float) $value > ($key === 'kilometrage' ? 4294967295 : 65535)
                || ($key !== 'kilometrage' && (int) $value === 0)
            )
        ) {
            $errors[] = $label . ' doit être un entier ' . ($key === 'kilometrage' ? 'positif ou nul.' : 'strictement positif.');
        }

        if ($kind === 'state' && !in_array($value, ['disponible', 'entretien'], true)) {
            $errors[] = 'État invalide.';
        }

        if ($kind === 'transmission' && !in_array($value, ['manuelle', 'automatique'], true)) {
            $errors[] = 'Transmission invalide.';
        }

        if ($kind === 'model' && !positive_id($value)) {
            $errors[] = 'Choisissez un modèle valide.';
        }
    }

    // Contrôles de cohérence entre les dates d'un élève
    if ($type === 'eleve' && valid_date($v['date_naissance_eleve'])) {
        if ($v['date_naissance_eleve'] >= date('Y-m-d')) {
            $errors[] = 'La naissance doit être antérieure à aujourd’hui.';
        }

        foreach (['date_code_eleve', 'date_permis_eleve'] as $k) {
            if ($v[$k] && $v[$k] < $v['date_naissance_eleve']) {
                $errors[] = 'La date du code ou du permis ne peut pas précéder la naissance.';
            }
        }
    }

    return $errors;
}

/* =========================================================
 * 3. Enregistrement (ajout ou modification)
 * ========================================================= */

function save_entity(string $type, array $def, array $v, int $id): int
{
    return write_transaction(function () use ($type, $def, $v, $id) {

        // Vérifications avant écriture
        if ($id && !query('SELECT 1 FROM ' . $type . ' WHERE ' . $def['pk'] . '=?', [$id])->fetchColumn()) {
            throw new DomainException('Cette fiche n’existe plus.');
        }
        if ($type === 'voiture' && !query('SELECT 1 FROM modele WHERE id_modele=?', [$v['id_modele']])->fetchColumn()) {
            throw new DomainException('Le modèle sélectionné n’existe plus.');
        }

        // Colonnes et valeurs (chaîne vide → NULL)
        $fields = array_keys($def['fields']);
        $values = array_map(fn($x) => $x === '' ? null : $x, array_values($v));

        // Modification
        if ($id) {
            $sets     = implode(',', array_map(fn($k) => $k . '=?', $fields));
            $values[] = $id;
            query('UPDATE ' . $type . ' SET ' . $sets . ' WHERE ' . $def['pk'] . '=?', $values);
        }

        // Ajout
        else {
            // Les espaces élèves/moniteurs ne sont pas ouverts. L'identifiant technique reste unique,
            // et aucun mot de passe utilisable n'est créé pour ces comptes.
            if (in_array($type, ['eleve', 'moniteur'], true)) {
                $fields[] = 'identifiant_' . $type;
                $values[] = $type . '_' . bin2hex(random_bytes(8));

                $fields[] = 'mot_de_passe_' . $type;
                $values[] = '!COMPTE_NON_ACTIVE';
            }

            $placeholders = implode(',', array_fill(0, count($fields), '?'));
            query('INSERT INTO ' . $type . ' (' . implode(',', $fields) . ') VALUES(' . $placeholders . ')', $values);
            $id = (int) db()->lastInsertId();
        }

        return $id;
    });
}