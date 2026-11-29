<?php

declare(strict_types=1);

final class Equipment
{
    /*
    |--------------------------------------------------------------------------
    | CONSULTATION DES ÉQUIPEMENTS
    |--------------------------------------------------------------------------
    */

    /**
     * Récupérer les équipements d'un agriculteur.
     */
    public static function allForFarmer(int $farmerId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT
                id_equipement,
                nom,
                type,
                date_achat,
                etat
             FROM equipements
             WHERE id_agriculteur = ?
             ORDER BY id_equipement DESC'
        );

        $stmt->execute([$farmerId]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer tous les équipements pour l'administrateur.
     * Seuls les équipements appartenant à de véritables agriculteurs
     * sont affichés.
     */
    public static function allForAdmin(): array
    {
        $stmt = Database::connection()->query(
            'SELECT
                e.id_equipement,
                e.nom,
                e.type,
                e.date_achat,
                e.etat,
                e.id_agriculteur,
                u.nom AS agriculteur_nom,
                u.email AS agriculteur_email
             FROM equipements e
             INNER JOIN agriculteurs a
                ON a.id_user = e.id_agriculteur
             INNER JOIN utilisateurs u
                ON u.id_user = a.id_user
             INNER JOIN roles r
                ON r.id_role = u.id_role
             WHERE r.nom_role = \'agriculteur\'
             ORDER BY e.id_equipement DESC'
        );

        return $stmt->fetchAll();
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTATION DES MAINTENANCES
    |--------------------------------------------------------------------------
    */

    /**
     * Récupérer les maintenances d'un agriculteur.
     */
    public static function maintenancesForFarmer(int $farmerId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT
                m.id_maintenance,
                m.date_maintenance,
                m.description,
                m.cout,
                m.nom_technicien,
                m.id_equipement,
                e.nom AS equipement_nom
             FROM maintenances m
             INNER JOIN equipements e
                ON e.id_equipement = m.id_equipement
             WHERE e.id_agriculteur = ?
             ORDER BY m.date_maintenance DESC,
                      m.id_maintenance DESC'
        );

        $stmt->execute([$farmerId]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer toutes les maintenances pour l'administrateur.
     */
    public static function maintenancesForAdmin(): array
    {
        $stmt = Database::connection()->query(
            'SELECT
                m.id_maintenance,
                m.date_maintenance,
                m.description,
                m.cout,
                m.nom_technicien,
                m.id_equipement,
                e.nom AS equipement_nom,
                u.nom AS agriculteur_nom
             FROM maintenances m
             INNER JOIN equipements e
                ON e.id_equipement = m.id_equipement
             INNER JOIN agriculteurs a
                ON a.id_user = e.id_agriculteur
             INNER JOIN utilisateurs u
                ON u.id_user = a.id_user
             INNER JOIN roles r
                ON r.id_role = u.id_role
             WHERE r.nom_role = \'agriculteur\'
             ORDER BY m.date_maintenance DESC,
                      m.id_maintenance DESC'
        );

        return $stmt->fetchAll();
    }


    /*
    |--------------------------------------------------------------------------
    | AJOUT D'UN ÉQUIPEMENT
    |--------------------------------------------------------------------------
    */

    /**
     * Ajouter un équipement pour l'agriculteur connecté.
     */
    public static function create(int $farmerId, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO equipements
                (nom, type, date_achat, etat, id_agriculteur)
             VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['nom'],
            $data['type'] ?: null,
            $data['date_achat'] ?: null,
            $data['etat'] ?: null,
            $farmerId
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | MODIFICATION DES ÉQUIPEMENTS
    |--------------------------------------------------------------------------
    */

    /**
     * Modifier un équipement appartenant à l'agriculteur.
     */
    public static function updateForFarmer(
        int $farmerId,
        int $equipmentId,
        array $data
    ): bool {
        $stmt = Database::connection()->prepare(
            'UPDATE equipements
             SET nom = ?, type = ?, date_achat = ?, etat = ?
             WHERE id_equipement = ?
               AND id_agriculteur = ?'
        );

        $stmt->execute([
            $data['nom'],
            $data['type'] ?: null,
            $data['date_achat'] ?: null,
            $data['etat'] ?: null,
            $equipmentId,
            $farmerId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Modifier n'importe quel équipement pour l'administrateur.
     */
    public static function updateForAdmin(
        int $equipmentId,
        array $data
    ): bool {
        $stmt = Database::connection()->prepare(
            'UPDATE equipements
             SET nom = ?, type = ?, date_achat = ?, etat = ?
             WHERE id_equipement = ?'
        );

        $stmt->execute([
            $data['nom'],
            $data['type'] ?: null,
            $data['date_achat'] ?: null,
            $data['etat'] ?: null,
            $equipmentId
        ]);

        return $stmt->rowCount() > 0;
    }


    /*
    |--------------------------------------------------------------------------
    | SUPPRESSION DES ÉQUIPEMENTS
    |--------------------------------------------------------------------------
    */

    /**
     * Supprimer un équipement appartenant à l'agriculteur.
     */
    public static function deleteForFarmer(
        int $farmerId,
        int $equipmentId
    ): bool {
        $stmt = Database::connection()->prepare(
            'DELETE FROM equipements
             WHERE id_equipement = ?
               AND id_agriculteur = ?'
        );

        $stmt->execute([
            $equipmentId,
            $farmerId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Supprimer n'importe quel équipement pour l'administrateur.
     * Les maintenances associées sont supprimées par CASCADE.
     */
    public static function deleteForAdmin(int $equipmentId): bool
    {
        $stmt = Database::connection()->prepare(
            'DELETE FROM equipements
             WHERE id_equipement = ?'
        );

        $stmt->execute([$equipmentId]);

        return $stmt->rowCount() > 0;
    }


    /*
    |--------------------------------------------------------------------------
    | AJOUT DES MAINTENANCES
    |--------------------------------------------------------------------------
    */

    /**
     * Ajouter une maintenance sur un équipement de l'agriculteur.
     */
    public static function createMaintenanceForFarmer(
        int $farmerId,
        array $data
    ): bool {
        $pdo = Database::connection();

        $check = $pdo->prepare(
            'SELECT id_equipement
             FROM equipements
             WHERE id_equipement = ?
               AND id_agriculteur = ?'
        );

        $check->execute([
            $data['id_equipement'],
            $farmerId
        ]);

        if (!$check->fetchColumn()) {
            return false;
        }

        self::insertMaintenance($pdo, $data);

        return true;
    }

    /**
     * Ajouter une maintenance sur n'importe quel équipement
     * pour l'administrateur.
     */
    public static function createMaintenanceForAdmin(array $data): bool
    {
        $pdo = Database::connection();

        $check = $pdo->prepare(
            'SELECT e.id_equipement
             FROM equipements e
             INNER JOIN agriculteurs a
                ON a.id_user = e.id_agriculteur
             INNER JOIN utilisateurs u
                ON u.id_user = a.id_user
             INNER JOIN roles r
                ON r.id_role = u.id_role
             WHERE e.id_equipement = ?
               AND r.nom_role = \'agriculteur\''
        );

        $check->execute([$data['id_equipement']]);

        if (!$check->fetchColumn()) {
            return false;
        }

        self::insertMaintenance($pdo, $data);

        return true;
    }

    /**
     * Insérer une maintenance dans la base de données.
     */
    private static function insertMaintenance(
        PDO $pdo,
        array $data
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO maintenances
                (date_maintenance, description, cout,
                 nom_technicien, id_equipement)
             VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['date_maintenance'],
            $data['description'] ?: null,
            $data['cout'] === '' ? null : $data['cout'],
            $data['nom_technicien'] ?: null,
            $data['id_equipement']
        ]);
    }




    /*
    |--------------------------------------------------------------------------
    | MODIFICATION DES MAINTENANCES
    |--------------------------------------------------------------------------
    */

    /**
     * Modifier une maintenance appartenant à l'agriculteur.
     * L'agriculteur ne peut modifier que les maintenances
     * de ses propres équipements.
     */
    public static function updateMaintenanceForFarmer(
        int $farmerId,
        int $maintenanceId,
        array $data
    ): bool {
        $stmt = Database::connection()->prepare(
            'UPDATE maintenances m
             INNER JOIN equipements e
                ON e.id_equipement = m.id_equipement
             SET
                m.date_maintenance = ?,
                m.description = ?,
                m.cout = ?,
                m.nom_technicien = ?
             WHERE m.id_maintenance = ?
               AND e.id_agriculteur = ?'
        );

        $stmt->execute([
            $data['date_maintenance'],
            $data['description'] ?: null,
            $data['cout'] === '' ? null : $data['cout'],
            $data['nom_technicien'] ?: null,
            $maintenanceId,
            $farmerId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Modifier n'importe quelle maintenance pour l'administrateur.
     * Seules les maintenances associées aux équipements
     * de véritables agriculteurs sont concernées.
     */
    public static function updateMaintenanceForAdmin(
        int $maintenanceId,
        array $data
    ): bool {
        $stmt = Database::connection()->prepare(
            'UPDATE maintenances m
             INNER JOIN equipements e
                ON e.id_equipement = m.id_equipement
             INNER JOIN agriculteurs a
                ON a.id_user = e.id_agriculteur
             INNER JOIN utilisateurs u
                ON u.id_user = a.id_user
             INNER JOIN roles r
                ON r.id_role = u.id_role
             SET
                m.date_maintenance = ?,
                m.description = ?,
                m.cout = ?,
                m.nom_technicien = ?
             WHERE m.id_maintenance = ?
               AND r.nom_role = \'agriculteur\''
        );

        $stmt->execute([
            $data['date_maintenance'],
            $data['description'] ?: null,
            $data['cout'] === '' ? null : $data['cout'],
            $data['nom_technicien'] ?: null,
            $maintenanceId
        ]);

        return $stmt->rowCount() > 0;
    }



    /*
    |--------------------------------------------------------------------------
    | SUPPRESSION DES MAINTENANCES
    |--------------------------------------------------------------------------
    */

    /**
     * Supprimer une maintenance appartenant à l'agriculteur.
     */
    public static function deleteMaintenanceForFarmer(
        int $farmerId,
        int $maintenanceId
    ): bool {
        $stmt = Database::connection()->prepare(
            'DELETE m
             FROM maintenances m
             INNER JOIN equipements e
                ON e.id_equipement = m.id_equipement
             WHERE m.id_maintenance = ?
               AND e.id_agriculteur = ?'
        );

        $stmt->execute([
            $maintenanceId,
            $farmerId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Supprimer n'importe quelle maintenance pour l'administrateur.
     */
    public static function deleteMaintenanceForAdmin(
        int $maintenanceId
    ): bool {
        $stmt = Database::connection()->prepare(
            'DELETE m
             FROM maintenances m
             INNER JOIN equipements e
                ON e.id_equipement = m.id_equipement
             INNER JOIN agriculteurs a
                ON a.id_user = e.id_agriculteur
             INNER JOIN utilisateurs u
                ON u.id_user = a.id_user
             INNER JOIN roles r
                ON r.id_role = u.id_role
             WHERE m.id_maintenance = ?
               AND r.nom_role = \'agriculteur\''
        );

        $stmt->execute([$maintenanceId]);

        return $stmt->rowCount() > 0;
    }
}
