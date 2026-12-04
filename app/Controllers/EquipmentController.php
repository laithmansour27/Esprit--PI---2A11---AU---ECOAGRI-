<?php
declare(strict_types=1);

class EquipmentController extends Controller
{
    /**
     * Vérifie que l'utilisateur est agriculteur ou administrateur.
     */
    private function authorizedUser(): array
    {
        return Auth::requireRole(['agriculteur', 'administrateur']);
    }

    /**
     * READ : afficher les équipements et les maintenances.
     */
    public function index(): void
    {
        $user = $this->authorizedUser();
        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        try {
            if ($isAdmin) {
                $equipements = Equipment::allForAdmin();
                $maintenances = Equipment::maintenancesForAdmin();
            } else {
                $equipements = Equipment::allForFarmer((int) $user['id_user']);
                $maintenances = Equipment::maintenancesForFarmer((int) $user['id_user']);
            }

            $error = null;

        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            $equipements = [];
            $maintenances = [];

            $error = 'Impossible de charger les équipements. Vérifiez la connexion à la base de données.';
        }

        $this->render(
            'dashboard/equipements',
            compact('user', 'isAdmin', 'equipements', 'maintenances', 'error') + [
                'title' => 'Équipements & maintenances',
                'currentPage' => 'equipements',
                'modules' => Module::available($user),
            ],
            'private'
        );
    }

    /**
     * CREATE : ajouter un équipement.
     * Réservé aux agriculteurs.
     */
    public function create(): void
    {
        $user = Auth::requireRole(['agriculteur']);
        Auth::csrf();

        $data = $this->equipmentInput();

        if (!$this->validEquipment($data)) {
            Session::flash('error', 'Vérifiez le nom, le type, l’état et la date d’achat.');
            redirect('/espace/equipements');
        }

        try {
            Equipment::create((int) $user['id_user'], $data);

            Session::flash('success', 'Équipement ajouté.');

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'Impossible d’ajouter cet équipement.');
        }

        redirect('/espace/equipements');
    }

    /**
     * UPDATE : modifier un équipement.
     * Agriculteur : uniquement ses équipements.
     * Administrateur : tous les équipements.
     */
    public function update(): void
    {
        $user = $this->authorizedUser();
        Auth::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_equipement'] ?? null,
            FILTER_VALIDATE_INT
        );

        $data = $this->equipmentInput();

        if (!$id || !$this->validEquipment($data, false)) {
            Session::flash('error', 'Données invalides pour la modification.');
            redirect('/espace/equipements');
        }

        try {
            if ($isAdmin) {
                $updated = Equipment::updateForAdmin((int) $id, $data);
            } else {
                $updated = Equipment::updateForFarmer(
                    (int) $user['id_user'],
                    (int) $id,
                    $data
                );
            }

            Session::flash(
                $updated ? 'success' : 'error',
                $updated
                    ? 'Équipement modifié.'
                    : 'Équipement introuvable ou inchangé.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'Impossible de modifier cet équipement.');
        }

        redirect('/espace/equipements');
    }

    /**
     * DELETE : supprimer un équipement.
     * Agriculteur : uniquement ses équipements.
     * Administrateur : tous les équipements.
     */
    public function delete(): void
    {
        $user = $this->authorizedUser();
        Auth::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_equipement'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            Session::flash('error', 'Équipement invalide.');
            redirect('/espace/equipements');
        }

        try {
            if ($isAdmin) {
                $deleted = Equipment::deleteForAdmin((int) $id);
            } else {
                $deleted = Equipment::deleteForFarmer(
                    (int) $user['id_user'],
                    (int) $id
                );
            }

            Session::flash(
                $deleted ? 'success' : 'error',
                $deleted ? 'Équipement supprimé.' : 'Équipement introuvable.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'Suppression impossible : vérifiez les données associées.');
        }

        redirect('/espace/equipements');
    }

    /**
     * CREATE : ajouter une maintenance.
     * Agriculteur : uniquement sur ses équipements.
     * Administrateur : sur tous les équipements.
     */
    public function createMaintenance(): void
    {
        $user = $this->authorizedUser();
        Auth::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $data = [
            'id_equipement' => filter_var(
                $_POST['id_equipement'] ?? null,
                FILTER_VALIDATE_INT
            ),
            'date_maintenance' => trim((string) ($_POST['date_maintenance'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'cout' => trim((string) ($_POST['cout'] ?? '')),
            'nom_technicien' => trim((string) ($_POST['nom_technicien'] ?? '')),
        ];

        if (
            !$data['id_equipement']
            || !$this->validDate($data['date_maintenance'])
            || mb_strlen($data['description']) > 5000
            || mb_strlen($data['nom_technicien']) > 100
            || (
                $data['cout'] !== ''
                && (
                    !is_numeric($data['cout'])
                    || (float) $data['cout'] < 0
                    || (float) $data['cout'] > 99999999
                )
            )
        ) {
            Session::flash('error', 'Vérifiez les informations de maintenance.');
            redirect('/espace/equipements');
        }

        try {
            if ($isAdmin) {
                $created = Equipment::createMaintenanceForAdmin($data);
            } else {
                $created = Equipment::createMaintenanceForFarmer(
                    (int) $user['id_user'],
                    $data
                );
            }

            Session::flash(
                $created ? 'success' : 'error',
                $created ? 'Maintenance enregistrée.' : 'Équipement introuvable.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'Impossible d’enregistrer cette maintenance.');
        }

        redirect('/espace/equipements');
    }

    /**
     * UPDATE : modifier une maintenance.
     * Agriculteur : uniquement ses maintenances.
     * Administrateur : toutes les maintenances.
     */
    public function updateMaintenance(): void
    {
        $user = $this->authorizedUser();
        Auth::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_maintenance'] ?? null,
            FILTER_VALIDATE_INT
        );

        $data = [
            'date_maintenance' => trim((string) ($_POST['date_maintenance'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'cout' => trim((string) ($_POST['cout'] ?? '')),
            'nom_technicien' => trim((string) ($_POST['nom_technicien'] ?? '')),
        ];

        if (
            !$id
            || !$this->validDate($data['date_maintenance'])
            || mb_strlen($data['description']) > 5000
            || mb_strlen($data['nom_technicien']) > 100
            || (
                $data['cout'] !== ''
                && (
                    !is_numeric($data['cout'])
                    || (float) $data['cout'] < 0
                    || (float) $data['cout'] > 99999999
                )
            )
        ) {
            Session::flash('error', 'Vérifiez les informations de modification de la maintenance.');
            redirect('/espace/equipements');
        }

        try {
            if ($isAdmin) {
                $updated = Equipment::updateMaintenanceForAdmin(
                    (int) $id,
                    $data
                );
            } else {
                $updated = Equipment::updateMaintenanceForFarmer(
                    (int) $user['id_user'],
                    (int) $id,
                    $data
                );
            }

            Session::flash(
                $updated ? 'success' : 'error',
                $updated
                    ? 'Maintenance modifiée avec succès.'
                    : 'Maintenance introuvable ou inchangée.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'Impossible de modifier cette maintenance.');
        }

        redirect('/espace/equipements');
    }

    /**
     * DELETE : supprimer une maintenance.
     * Agriculteur : uniquement ses maintenances.
     * Administrateur : toutes les maintenances.
     */
    public function deleteMaintenance(): void
    {
        $user = $this->authorizedUser();
        Auth::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_maintenance'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            Session::flash('error', 'Maintenance invalide.');
            redirect('/espace/equipements');
        }

        try {
            if ($isAdmin) {
                $deleted = Equipment::deleteMaintenanceForAdmin((int) $id);
            } else {
                $deleted = Equipment::deleteMaintenanceForFarmer(
                    (int) $user['id_user'],
                    (int) $id
                );
            }

            Session::flash(
                $deleted ? 'success' : 'error',
                $deleted ? 'Maintenance supprimée.' : 'Maintenance introuvable.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'Impossible de supprimer cette maintenance.');
        }

        redirect('/espace/equipements');
    }

    /**
     * Récupérer les données d'un équipement depuis le formulaire.
     */
    private function equipmentInput(): array
    {
        return [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'type' => trim((string) ($_POST['type'] ?? '')),
            'date_achat' => trim((string) ($_POST['date_achat'] ?? '')),
            'etat' => trim((string) ($_POST['etat'] ?? '')),
        ];
    }

    /**
     * Valider les données d'un équipement.
     */
    private function validEquipment(array $data, bool $dateOptional = true): bool
    {
        return $data['nom'] !== ''
            && mb_strlen($data['nom']) <= 100
            && mb_strlen($data['type']) <= 60
            && mb_strlen($data['etat']) <= 40
            && $this->validDate($data['date_achat'], $dateOptional);
    }

    /**
     * Vérifier le format d'une date.
     */
    private function validDate(string $date, bool $optional = false): bool
    {
        if ($optional && $date === '') {
            return true;
        }

        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }
}
