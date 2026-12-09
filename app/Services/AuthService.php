<?php

namespace App\Services;

use App\Models\EnseignantModel;
use CodeIgniter\I18n\Time;

/**
 * Authentification et réinitialisation du mot de passe.
 */
class AuthService
{
	public const DEMANDE_ENVOYEE     = 'envoyee';
	public const DEMANDE_INCONNU     = 'inconnu';
	public const DEMANDE_ECHEC_ENVOI = 'echec_envoi';

	public const JETON_VALIDE   = 'valide';
	public const JETON_INVALIDE = 'invalide';
	public const JETON_EXPIRE   = 'expire';

	private const DUREE_JETON_HEURES = 1;

	private EnseignantModel $modeleEnseignant;
	private MailService $mailService;

	public function __construct(?MailService $mailService = null, ?EnseignantModel $modeleEnseignant = null)
	{
		$this->mailService      = $mailService ?? service('mailService');
		$this->modeleEnseignant = $modeleEnseignant ?? new EnseignantModel();
	}

	// ------------------------------------------------------------------
	//  Connexion
	// ------------------------------------------------------------------

	public function authentifier(string $identifiant, string $motDePasse): ?array
	{
		$utilisateur = $this->trouverParIdentifiant($identifiant);

		if (! $utilisateur || ! password_verify($motDePasse, $utilisateur['password'])) {
			return null;
		}

		return $utilisateur;
	}

	// ------------------------------------------------------------------
	//  Mot de passe oublié
	// ------------------------------------------------------------------

	public function demanderReinitialisation(string $identifiant): string
	{
		$utilisateur = $this->trouverParIdentifiant($identifiant);

		if (! $utilisateur) {
			return self::DEMANDE_INCONNU;
		}

		$jeton    = bin2hex(random_bytes(16));
		$expireLe = Time::now()->addHours(self::DUREE_JETON_HEURES);

		$this->modeleEnseignant->update($utilisateur['code_enseignant'], [
			'reset_token'   => $this->empreinte($jeton),
			'reset_expires' => $expireLe->toDateTimeString(),
		]);

		$lien = site_url('reinitialiser/' . $jeton);

		$message = 'Bonjour ' . esc($utilisateur['prenom']) . ' ' . esc($utilisateur['nom']) . ",<br><br>"
			. 'Vous avez demandé la réinitialisation de votre mot de passe.<br>'
			. 'Cliquez sur le lien ci-dessous (valable ' . self::DUREE_JETON_HEURES . ' heure) :<br><br>'
			. '<a href="' . $lien . '">Réinitialiser mon mot de passe</a><br><br>'
			. 'Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message.';

		$envoye = $this->mailService->envoyer(
			$utilisateur['email'],
			'Réinitialisation de votre mot de passe',
			$message
		);

		return $envoye ? self::DEMANDE_ENVOYEE : self::DEMANDE_ECHEC_ENVOI;
	}

	public function verifierJeton(string $jeton): string
	{
		$utilisateur = $this->trouverParJeton($jeton);

		if (! $utilisateur) {
			return self::JETON_INVALIDE;
		}

		return $this->estExpire($utilisateur) ? self::JETON_EXPIRE : self::JETON_VALIDE;
	}

	public function reinitialiserMotDePasse(string $jeton, string $nouveauMotDePasse): string
	{
		$utilisateur = $this->trouverParJeton($jeton);

		if (! $utilisateur) {
			return self::JETON_INVALIDE;
		}

		if ($this->estExpire($utilisateur)) {
			return self::JETON_EXPIRE;
		}

		$this->modeleEnseignant->update($utilisateur['code_enseignant'], [
			'password'      => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT),
			'reset_token'   => null,
			'reset_expires' => null,
		]);

		return self::JETON_VALIDE;
	}

	// ------------------------------------------------------------------
	//  Interne
	// ------------------------------------------------------------------

	private function trouverParIdentifiant(string $identifiant): ?array
	{
		return $this->modeleEnseignant
			->groupStart()
				->where('code_enseignant', $identifiant)
				->orWhere('email', $identifiant)
			->groupEnd()
			->first();
	}

	private function trouverParJeton(string $jeton): ?array
	{
		return $this->modeleEnseignant
			->where('reset_token', $this->empreinte($jeton))
			->first();
	}

	private function estExpire(array $utilisateur): bool
	{
		return ! empty($utilisateur['reset_expires'])
			&& Time::now()->isAfter($utilisateur['reset_expires']);
	}

	private function empreinte(string $jeton): string
	{
		return hash('sha256', $jeton);
	}
}
