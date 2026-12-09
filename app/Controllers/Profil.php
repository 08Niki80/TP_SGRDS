<?php

namespace App\Controllers;

use App\Services\EnseignantService;
use App\Services\ProfilService;
use App\Services\RessourceService;

/**
 * Contrôleur fin : lit la requête, vérifie l'accès, délègue aux services,
 * puis choisit la vue ou la redirection.
 */
class Profil extends BaseController
{
	protected $authController;
	protected ProfilService $profilService;
	protected EnseignantService $enseignantService;
	protected RessourceService $ressourceService;

	public function __construct()
	{
		helper(['form']);

		$this->authController    = new Auth();
		$this->profilService     = service('profilService');
		$this->enseignantService = service('enseignantService');
		$this->ressourceService  = service('ressourceService');
	}

	// ------------------------------------------------------------------
	//  Accès
	// ------------------------------------------------------------------

	private function redirigerSiNonConnecte()
	{
		if ($this->authController->estConnected()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}

		return null;
	}

	private function estDirecteur(): bool
	{
		$session = session();

		return $session->get('connected') && $session->get('fonction') === 'DE';
	}

	private function donneesVueProfil(array $utilisateur): array
	{
		return [
			'user'       => $utilisateur,
			'validation' => session()->getFlashdata('validation'),
			'error'      => session()->getFlashdata('error'),
			'message'    => session()->getFlashdata('message'),
		];
	}

	// ------------------------------------------------------------------
	//  Profil
	// ------------------------------------------------------------------

	public function index()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		$utilisateur = $this->profilService->obtenirProfil(session()->get('code'));

		return view('profil/profil', $this->donneesVueProfil($utilisateur));
	}

	public function edit()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		$utilisateur = $this->profilService->obtenirProfil(session()->get('code'));

		return view('profil/modification', $this->donneesVueProfil($utilisateur));
	}

	public function update()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		$session = session();
		$code    = $session->get('code');

		$regles = [
			'nom'    => 'required|max_length[100]',
			'prenom' => 'required|max_length[100]',
			'email'  => "required|valid_email|is_unique[enseignant.email,code_enseignant,{$code}]|max_length[255]",
		];

		if (! $this->validate($regles)) {
			return redirect()
				->to(site_url('profil/modifier'))
				->with('validation', $this->validator)
				->withInput();
		}

		$this->profilService->mettreAJourProfil($code, [
			'nom'    => $this->request->getPost('nom'),
			'prenom' => $this->request->getPost('prenom'),
			'email'  => $this->request->getPost('email'),
		]);

		$session->setFlashdata('message', 'Votre profil a été mis à jour avec succès.');

		return redirect()->to(site_url('profil'));
	}

	// ------------------------------------------------------------------
	//  Mot de passe
	// ------------------------------------------------------------------

	public function change_password()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		return view('profil/modifier_mdp');
	}

	public function save_password()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		$regles = [
			'current_password' => 'required',
			'new_password'     => 'required|min_length[8]',
			'confirm_password' => 'required|matches[new_password]',
		];

		$messages = [
			'confirm_password' => [
				'matches' => 'La confirmation ne correspond pas au nouveau mot de passe.',
			],
			'new_password' => [
				'min_length' => 'Le mot de passe doit faire au moins 8 caractères.',
			],
		];

		if (! $this->validate($regles, $messages)) {
			return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
		}

		$modifie = $this->profilService->changerMotDePasse(
			session()->get('code'),
			$this->request->getPost('current_password'),
			$this->request->getPost('new_password')
		);

		if (! $modifie) {
			return redirect()->back()->withInput()->with('error', 'Le mot de passe actuel est incorrect.');
		}

		return redirect()->to(site_url('profil'))
						->with('message', 'Votre mot de passe a été modifié avec succès.');
	}

	// ------------------------------------------------------------------
	//  Création d'enseignant 
	// ------------------------------------------------------------------

	public function create_teacher()
	{
		if (! $this->estDirecteur()) {
			return redirect()->to(site_url('profil'));
		}

		return view('profil/creer_enseignant');
	}

	public function store_teacher()
	{
		if (! $this->estDirecteur()) {
			return redirect()->to(site_url('profil'));
		}

		$regles = [
			'nom'      => 'required|min_length[2]|max_length[50]',
			'prenom'   => 'required|min_length[2]|max_length[50]',
			'email'    => 'required|valid_email|is_unique[enseignant.email]',
			'username' => 'required|min_length[3]|is_unique[enseignant.code_enseignant]',
		];

		if (! $this->validate($regles)) {
			return view('profil/creer_enseignant', [
				'validation' => $this->validator,
			]);
		}

		$this->enseignantService->creerEnseignant([
			'code'   => $this->request->getPost('username'),
			'nom'    => $this->request->getPost('nom'),
			'prenom' => $this->request->getPost('prenom'),
			'email'  => $this->request->getPost('email'),
		]);

		return redirect()->to(site_url('profil'))
						->with('message', 'Enseignant créé avec succès (Mdp: ' . EnseignantService::MOT_DE_PASSE_PAR_DEFAUT . ').');
	}

	// ------------------------------------------------------------------
	//  Ressources
	// ------------------------------------------------------------------

	public function gestionRessources()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		return view('profil/gestion_ressources', [
			'teacherResources' => $this->ressourceService->obtenirCodesRessourcesEnseignant(session()->get('code')),
		]);
	}

	public function updateRessources()
	{
		if ($redirection = $this->redirigerSiNonConnecte()) {
			return $redirection;
		}

		$this->ressourceService->mettreAJourRessourcesEnseignant(
			session()->get('code'),
			$this->request->getPost('resources') ?? []
		);

		return redirect()->to(site_url('profil/gestion-ressources'))
						->with('message', 'Ressources mises à jour avec succès.');
	}

	public function getResourcesBySemester()
	{
		$ressources = $this->ressourceService->obtenirRessourcesParSemestre($this->request->getGet('semester'));

		return $this->response->setJSON($ressources);
	}
}
