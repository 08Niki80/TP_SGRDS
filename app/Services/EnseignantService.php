<?php

namespace App\Services;

use App\Models\EnseignantModel;

/**
 * Gestion des comptes enseignants.
 */
class EnseignantService
{
	public const MOT_DE_PASSE_PAR_DEFAUT = 'changeme123';

	private EnseignantModel $modeleEnseignant;

	public function __construct(?EnseignantModel $modeleEnseignant = null)
	{
		$this->modeleEnseignant = $modeleEnseignant ?? new EnseignantModel();
	}

	public function creerEnseignant(array $donnees): bool
	{
		$enregistrement = [
			'code_enseignant' => $donnees['code'],
			'nom'             => $donnees['nom'],
			'prenom'          => $donnees['prenom'],
			'email'           => $donnees['email'],
			'fonction'        => 'ENS',
			'password'        => password_hash(self::MOT_DE_PASSE_PAR_DEFAUT, PASSWORD_DEFAULT),
		];

		return $this->modeleEnseignant->insert($enregistrement) !== false;
	}
}
