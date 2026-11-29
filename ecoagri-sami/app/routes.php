<?php
/** Routes de l'application : Front Office public et espace privé protégé. */
return [
    // FRONT OFFICE : pages publiques
    'GET /' => ['HomeController', 'index'],
    'GET /projet' => ['HomeController', 'project'],
    'GET /services' => ['HomeController', 'services'],

    // AUTHENTIFICATION
    'GET /connexion' => ['AuthController', 'login'],
    'POST /connexion' => ['AuthController', 'login'],
    'GET /inscription' => ['AuthController', 'register'],
    'POST /inscription' => ['AuthController', 'register'],
    'POST /deconnexion' => ['AuthController', 'logout'],

    // ESPACE PRIVÉ COMMUN : le rôle est contrôlé dans chaque contrôleur.
    'GET /espace/dashboard' => ['DashboardController', 'index'],
    'GET /espace/module' => ['DashboardController', 'module'],

    // Fonctionnalités agriculteur
    'GET /espace/equipements' => ['EquipmentController', 'index'],
    'POST /espace/equipements/creer' => ['EquipmentController', 'create'],
    'POST /espace/equipements/modifier' => ['EquipmentController', 'update'],
    'POST /espace/equipements/supprimer' => ['EquipmentController', 'delete'],
    'POST /espace/maintenances/creer' => ['EquipmentController', 'createMaintenance'],
    'POST /espace/maintenances/supprimer' => ['EquipmentController', 'deleteMaintenance'],
    'POST /espace/maintenances/modifier' => ['EquipmentController', 'updateMaintenance'],

    // Fonctionnalités administrateur
    'GET /admin/utilisateurs' => ['UserController', 'index'],
    'GET /admin/utilisateurs/ajouter' => ['UserController', 'create'],
    'POST /admin/utilisateurs/ajouter' => ['UserController', 'create'],
    'GET /admin/utilisateurs/modifier' => ['UserController', 'edit'],
    'POST /admin/utilisateurs/modifier' => ['UserController', 'edit'],
    'POST /admin/utilisateurs/supprimer' => ['UserController', 'delete'],

];
