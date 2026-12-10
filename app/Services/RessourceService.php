<?php

namespace App\Services;

use App\Models\EnseignantModel;
use App\Models\RessourceModel;

/**
 * Gestion des ressources enseignées par un enseignant.
 */
class RessourceService
{
	private EnseignantModel $modeleEnseignant;
	private RessourceModel $modeleRessource;

	public function __construct(?EnseignantModel $modeleEnseignant = null, ?RessourceModel $modeleRessource = null)
	{
		$this->modeleEnseignant = $modeleEnseignant ?? new EnseignantModel();
		$this->modeleRessource  = $modeleRessource ?? new RessourceModel();
	}

	public function obtenirCodesRessourcesEnseignant(string $codeEnseignant): array
	{
		$lignes = $this->modeleEnseignant->getRessourcesParEnseignant($codeEnseignant);

		return array_column($lignes, 'code_ressource');
	}

	public function mettreAJourRessourcesEnseignant(string $codeEnseignant, array $codesRessources): bool
	{
		$db = db_connect();
		$db->transStart();

		$db->table('enseignant_ressource')
		->where('code_enseignant', $codeEnseignant)
		->delete();

		foreach (array_unique($codesRessources) as $codeRessource) {
			$this->modeleEnseignant->addRessourceEnseignant($codeEnseignant, $codeRessource);
		}

		$db->transComplete();

		return $db->transStatus();
	}

	public function obtenirRessourcesParSemestre($semestre): array
	{
		return $this->modeleRessource->getRessourcesParSemestrePourAjax($semestre);
	}
}
