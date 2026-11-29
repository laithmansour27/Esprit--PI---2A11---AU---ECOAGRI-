
<?php

class Module
{
    /**
     * Définition des modules disponibles et des rôles autorisés.
     */
    public static function definitions(): array
    {
        return [
            'parcelles' => [
                'name'        => 'Parcelles & cultures',
                'icon'        => '▦',
                'description' => 'Une vision claire de vos terres, de vos sols et de vos cultures.',
                'roles'       => ['agriculteur', 'conseiller', 'administrateur'],
            ],

            'irrigation' => [
                'name'        => 'Irrigation',
                'icon'        => '◉',
                'description' => 'Suivez les apports en eau et les opérations d’irrigation.',
                'roles'       => ['agriculteur', 'conseiller', 'administrateur'],
            ],

            'marketplace' => [
                'name'        => 'Marketplace',
                'icon'        => '▧',
                'description' => 'Découvrez les produits agricoles validés de la communauté.',
                'roles'       => ['agriculteur', 'administrateur'],
            ],

            'equipements' => [
                'name'        => 'Équipements & maintenances',
                'icon'        => '⚙',
                'description' => 'Suivez votre matériel agricole et son historique de maintenance.',
                'roles'       => ['agriculteur', 'administrateur'],
            ],

            'dechets' => [
                'name'        => 'Déchets agricoles',
                'icon'        => '♧',
                'description' => 'Donnez une seconde vie aux ressources de votre exploitation.',
                'roles'       => ['agriculteur'],
            ],

            'conseils' => [
                'name'        => 'Conseils & alertes',
                'icon'        => '☀',
                'description' => 'Retrouvez les publications et alertes de vos conseillers.',
                'roles'       => ['agriculteur', 'conseiller', 'administrateur'],
            ],

            'utilisateurs' => [
                'name'        => 'Utilisateurs',
                'icon'        => '♙',
                'description' => 'Centralisez les comptes et consultez les rôles de la plateforme.',
                'roles'       => ['administrateur'],
            ],
        ];
    }

    /**
     * Retourne uniquement les modules accessibles à l'utilisateur.
     */
    public static function available(array $user): array
    {
        return array_filter(
            self::definitions(),
            fn($module) => in_array(
                $user['nom_role'],
                $module['roles'],
                true
            )
        );
    }

    /**
     * Récupère les données d'un module selon le rôle de l'utilisateur.
     */
    public static function rows(string $key, array $user): array
    {
        $isFarmer = $user['nom_role'] === 'agriculteur';

        // Requêtes SQL des différents modules.
        $queries = [

            // PARCELLES
            'parcelles' => [
                'SELECT
                    p.nom AS Parcelle,
                    p.surface_ha AS `Surface (ha)`,
                    p.localisation AS Localisation,
                    e.nom AS Exploitation,
                    t.nom AS Sol
                 FROM parcelles p
                 JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                 LEFT JOIN types_sol t
                    ON t.id_type_sol = p.id_type_sol'
                    . ($isFarmer ? ' WHERE e.id_agriculteur = ?' : ''),

                $isFarmer ? [$user['id_user']] : [],
            ],

            // IRRIGATION
            'irrigation' => [
                'SELECT
                    i.date_irrigation AS Date,
                    p.nom AS Parcelle,
                    i.volume_m3 AS `Volume (m³)`,
                    i.methode AS Méthode,
                    s.nom AS Source
                 FROM irrigations i
                 JOIN parcelles p
                    ON p.id_parcelle = i.id_parcelle
                 JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                 JOIN sources_eau s
                    ON s.id_source = i.id_source'
                    . ($isFarmer ? ' WHERE e.id_agriculteur = ?' : '')
                    . ' ORDER BY i.date_irrigation DESC',

                $isFarmer ? [$user['id_user']] : [],
            ],

            // MARKETPLACE
            'marketplace' => [
                "SELECT
                    nom AS Produit,
                    categorie AS Catégorie,
                    prix AS `Prix (DT)`,
                    stock AS Stock,
                    unite AS Unité,
                    statut AS Statut
                 FROM produits"
                    . ($isFarmer ? " WHERE (statut = 'valide' OR id_agriculteur = ?)" : ''),

                $isFarmer ? [$user['id_user']] : [],
            ],

            // ÉQUIPEMENTS
            'equipements' => $isFarmer
                ? [
                    'SELECT
                        nom AS Équipement,
                        type AS Type,
                        date_achat AS `Date d’achat`,
                        etat AS État
                     FROM equipements
                     WHERE id_agriculteur = ?
                     ORDER BY id_equipement DESC',

                    [$user['id_user']],
                ]
                : [
                    'SELECT
                        e.nom AS Équipement,
                        e.type AS Type,
                        e.date_achat AS `Date d’achat`,
                        e.etat AS État,
                        u.nom AS Agriculteur
                     FROM equipements e
                     INNER JOIN agriculteurs a
                        ON a.id_user = e.id_agriculteur
                     INNER JOIN utilisateurs u
                        ON u.id_user = a.id_user
                     INNER JOIN roles r
                        ON r.id_role = u.id_role
                     WHERE r.nom_role = ?
                     ORDER BY e.id_equipement DESC',

                    ['agriculteur'],
                ],

            // DÉCHETS AGRICOLES
            'dechets' => [
                'SELECT
                    type AS Type,
                    quantite_kg AS `Quantité (kg)`,
                    localisation AS Localisation
                 FROM dechets
                 WHERE id_agriculteur = ?',

                [$user['id_user']],
            ],

            // CONSEILS
            'conseils' => [
                'SELECT
                    p.titre AS Titre,
                    p.type AS Type,
                    c.nom AS Catégorie,
                    p.region AS Région,
                    p.niveau AS Niveau,
                    p.contenu AS Contenu
                 FROM publications p
                 JOIN categories_info c
                    ON c.id_categorie = p.id_categorie
                 ORDER BY p.date_publication DESC',

                [],
            ],

            // UTILISATEURS
            'utilisateurs' => [
                'SELECT
                    u.nom AS Nom,
                    u.email AS Email,
                    r.nom_role AS Rôle,
                    u.date_creation AS Inscription
                 FROM utilisateurs u
                 JOIN roles r
                    ON r.id_role = u.id_role',

                [],
            ],
        ];

        // Vérification des droits d'accès au module.
        if (!isset(self::available($user)[$key])) {
            throw new LogicException('Accès interdit');
        }

        // Exécution de la requête SQL.
        [$sql, $params] = $queries[$key];

        $stmt = Database::connection()->prepare($sql . ' LIMIT 200');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
