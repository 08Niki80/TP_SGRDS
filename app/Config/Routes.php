<?php

use CodeIgniter\Router\RouteCollection;


/**
 * @var RouteCollection $routes
 */
// Connexion
$routes->get('/', 'Connexion::connexion');
$routes->get('connecter', 'Connexion::connexion');
$routes->post('connecter', 'Connexion::traiterConnexion');

$routes->post('deconnecter', 'Connexion::deconnecter');

// Profile
$routes->get('profil', 'Profil::index');
$routes->post('profil', 'Profil::update');

$routes->get('profil/modifier', 'Profil::edit');
$routes->post('profil/mettre-a-jour', 'Profil::update');

$routes->get('profil/modifier-mot-de-passe', 'Profil::changeMotDePasse');
$routes->post('profil/sauvegarder', 'Profil::saveMotDePasse');

$routes->get('profil/creer-enseignant', 'Profil::createEnseignant');
$routes->post('profil/sauvegarder-enseignant', 'Profil::storeEnseignant');

$routes->get('profil/gestion-ressources', 'Profil::gestionRessources');
$routes->post('profil/update-ressources', 'Profil::updateRessources');
$routes->get('profil/getResourcesBySemester', 'Profil::getRessourcesParSemestre');


// Mot de passe oublié
$routes->get('mot-de-passe-oublie', 'Connexion::MotDePasseOublie');
$routes->post('mot-de-passe-oublie', 'Connexion::traiterMotDePasseOublie');

$routes->get('reinitialiser/(:segment)', 'Connexion::Reinitialisation/$1');
$routes->post('reinitialiser/(:segment)', 'Connexion::traiterReinitialisation/$1');

// DS
$routes->get('ds', 'DS::index');
$routes->get('ds/ajouter', 'DS::ajout');
$routes->post('ds/sauvegarder', 'DS::save');
$routes->get('ds/detail/(:num)', 'DS::detail/$1');
$routes->get('ds/valider/(:num)', 'DS::validerRattrapage/$1');
$routes->get('ds/refuser/(:num)', 'DS::refuserRattrapage/$1');
$routes->get('ds/modifier/(:num)', 'DS::modifier/$1');
$routes->post('ds/modifier/(:num)', 'DS::update/$1');
$routes->post('ds/supprimer/(:num)', 'DS::supprimer/$1');
$routes->get('ds/getResourcesBySemester', 'DS::getRessourcesParSemestre');
$routes->get('ds/getTeachersByResource', 'DS::getEnseignantsParRessource');
$routes->get('ds/getStudentsBySemester', 'DS::getEtudiantsParSemestre');


// Rattrapage
$routes->get('rattrapage', 'Rattrapage::index');
$routes->get('rattrapage/ajouter/(:num)', 'Rattrapage::ajout/$1');
$routes->post('rattrapage/sauvegarder/(:num)', 'Rattrapage::save/$1');
$routes->get('rattrapage/detail/(:num)', 'Rattrapage::detail/$1');
$routes->get('rattrapage/modifier/(:num)', 'Rattrapage::modifier/$1');
$routes->post('rattrapage/modifier/(:num)', 'Rattrapage::update/$1');
$routes->get('rattrapage/refuser/(:num)', 'Rattrapage::refuser/$1');
$routes->post('rattrapage/supprimer/(:num)', 'Rattrapage::supprimer/$1');

