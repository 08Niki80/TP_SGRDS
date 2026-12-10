<?php

namespace App\Controllers;

use App\Services\ConnexionService;

class Connexion extends BaseController
{
	protected $connexionService;

	public function __construct()
	{
		$this->connexionService = service('connexion');
	}

	private function demarrerSession(array $utilisateur): void
	{
		$session = session();

		$session->regenerate();

		$session->set([
			'connected' => true,
			'code'      => $utilisateur['code_enseignant'],
			'nom'       => $utilisateur['nom'],
			'prenom'    => $utilisateur['prenom'],
			'email'     => $utilisateur['email'],
			'fonction'  => $utilisateur['fonction'],
		]);
	}

	// -------------------------------------------------------------------
	//  Contrôles d'accès
	//  ATTENTION : ces méthodes retournent true quand l'accès est REFUSÉ
	// -------------------------------------------------------------------

	public function estConnecte()
	{
		return ! session()->get('connected');
	}

	public function estDE()
	{
		return session()->get('fonction') !== 'DE';
	}

	public function estENS()
	{
		return session()->get('fonction') !== 'ENS';
	}

	// -------------------------------------------------------------------
	//  Connexion
	// -------------------------------------------------------------------

	public function connexion()
	{
		helper('form');

		$session = session();

		if ($session->get('connected')) {
			$urlRedirection = $session->getTempdata('redirect_after_login');
			if ($urlRedirection) {
				return redirect()->to(site_url($urlRedirection));
			}
			return redirect()->to(site_url('rattrapage'));
		}

		return view('connexion/login', [
			'error'   => $session->getFlashdata('error'),
			'message' => $session->getFlashdata('message'),
		]);
	}

	public function traiterConnexion()
	{
		helper(['form', 'cookie']);

		$regles = [
			'username' => 'required',
			'password' => 'required',
		];

		if (! $this->validate($regles)) {
			return view('connexion/login', [
				'error' => 'Veuillez remplir tous les champs.',
			]);
		}

		$utilisateur = $this->connexionService->authentifier(
			$this->request->getPost('username'),
			$this->request->getPost('password')
		);

		if (! $utilisateur) {
			return view('connexion/login', [
				'error' => 'Identifiant ou mot de passe incorrect.',
			]);
		}

		$this->demarrerSession($utilisateur);

		$urlRedirection = session()->getTempdata('redirect_after_login');
		if ($urlRedirection) {
			return redirect()->to(site_url($urlRedirection))->with('success', 'Connexion réussie. Redirection vers le détail DS.');
		}

		return redirect()->to(site_url('rattrapage'));
	}

	// -------------------------------------------------------------------
	//  Mot de passe oublié
	// -------------------------------------------------------------------

	public function MotDePasseOublie()
	{
		helper('form');

		return view('connexion/forgot_password', [
			'error'   => session()->getFlashdata('error'),
			'message' => session()->getFlashdata('message'),
		]);
	}

	public function traiterMotDePasseOublie()
	{
		helper('form');

		$identifiant = trim($this->request->getPost('login') ?? '');

		if ($identifiant === '') {
			return view('connexion/forgot_password', [
				'error' => 'Veuillez saisir votre identifiant universitaire ou votre email.',
			]);
		}

		$resultat = $this->connexionService->demanderReinitialisation($identifiant);

		if ($resultat === ConnexionService::DEMANDE_ECHEC_ENVOI) {
			return view('connexion/forgot_password', [
				'error' => 'Erreur lors de l’envoi de l’email de réinitialisation.',
			]);
		}

		return view('connexion/forgot_password', [
			'message' => 'Si un compte existe pour cet identifiant, un email de réinitialisation a été envoyé.',
		]);
	}

	// -------------------------------------------------------------------
	//  Nouveau mot de passe
	// -------------------------------------------------------------------

	public function Reinitialisation(?string $token = null)
	{
		helper('form');

		if ($token === null) {
			return redirect()->to(site_url('connecter'));
		}

		$statut = $this->connexionService->verifierJeton($token);

		if ($statut !== ConnexionService::JETON_VALIDE) {
			session()->setFlashdata('error', $this->messageJeton($statut));
			return redirect()->to(site_url('connecter'));
		}

		return view('connexion/reset_password', [
			'token' => $token,
			'error' => session()->getFlashdata('error'),
		]);
	}

	public function traiterReinitialisation(string $token)
	{
		helper('form');

		$regles = [
			'password'         => 'required|min_length[8]',
			'password_confirm' => 'required|matches[password]',
		];

		if (! $this->validate($regles)) {
			session()->setFlashdata('error', 'Mot de passe invalide ou non identique.');
			return redirect()->to(site_url('reinitialiser/' . $token));
		}

		$statut = $this->connexionService->reinitialiserMotDePasse($token, $this->request->getPost('password'));

		if ($statut !== ConnexionService::JETON_VALIDE) {
			session()->setFlashdata('error', $this->messageJeton($statut));
			return redirect()->to(site_url('connecter'));
		}

		session()->setFlashdata('message', 'Mot de passe modifié, vous pouvez vous connecter.');
		return redirect()->to(site_url('connecter'));
	}

	private function messageJeton(string $statut): string
	{
		return $statut === ConnexionService::JETON_EXPIRE
			? 'Lien de réinitialisation expiré.'
			: 'Lien de réinitialisation invalide.';
	}

	// -------------------------------------------------------------------
	//  Déconnexion
	// -------------------------------------------------------------------

	public function deconnecter()
	{
		session()->destroy();

		return redirect()->to(site_url('/connecter'))->deleteCookie('remember_code');
	}
}
