<?php

namespace App\Services;

use App\Models\AbsenceModel;
use App\Models\DsModel;
use App\Models\EnseignantModel;
use App\Models\EtudiantModel;
use App\Models\RessourceModel;
use App\Models\SemestreModel;

class DsService
{
	protected $dsModel;
	protected $semestreModel;
	protected $ressourceModel;
	protected $enseignantModel;
	protected $etudiantModel;
	protected $absenceModel;
	protected $notificationService;

	public function __construct()
	{
		$this->dsModel             = new DsModel();
		$this->semestreModel       = new SemestreModel();
		$this->ressourceModel      = new RessourceModel();
		$this->enseignantModel     = new EnseignantModel();
		$this->etudiantModel       = new EtudiantModel();
		$this->absenceModel        = new AbsenceModel();
		$this->notificationService = service('notification');
	}

	public function getDonneesListe($filters, $perPage)
	{
		$this->dsModel->updateEtatByAbsences();
		$this->dsModel->updateEtatByRattrapageDate();

		return [
			'dsList'    => $this->dsModel->getPaginatedDS($perPage, $filters),
			'pager'     => $this->dsModel->pager,
			'filters'   => $filters,
			'semesters' => $this->semestreModel->getAllSemestersForDropdown(),
			'resources' => $this->ressourceModel->getAllResourcesForDropdown(),
			'teachers'  => $this->enseignantModel->getAllTeachersForDropdown(),
		];
	}

	public function getDetailsDs($id, $perPage, $keyword)
	{
		$ds = $this->dsModel->getDsWithDetails($id);
		if (!$ds) {
			return null;
		}

		return [
			'ds'       => $ds,
			'students' => $this->etudiantModel->getAbsentStudentsForDs($id, $perPage, $keyword),
			'pager'    => $this->etudiantModel->pager,
			'keyword'  => $keyword,
		];
	}

	public function getDonneesAjout($semester, $perPage, $keyword)
	{
		$semesters        = $this->semestreModel->getAllSemestersForDropdown();
		$selectedSemester = array_key_first($semesters) ?? '';

		$resourcesRaw = $this->ressourceModel->getResourcesBySemesterForDropdown($selectedSemester);
		$resources    = [];
		foreach ($resourcesRaw as $code => $nom) {
			$resources[$code] = $code . ' - ' . $nom;
		}
		$selectedResource = array_key_first($resources) ?? '';

		$teachers = $this->enseignantModel->getTeachersByResourceForDropdown($selectedResource);
		$types    = ['MACHINE' => 'Machine', 'PAPIER' => 'Papier', 'ORAL' => 'Oral'];

		return [
			'keyword'    => $keyword,
			'students'   => $this->etudiantModel->getPaginatedStudentsBySemester($semester, $perPage, $keyword),
			'pager'      => $this->etudiantModel->pager,
			'semesters'  => $semesters,
			'resources'  => $resources,
			'teachers'   => $teachers,
			'types'      => $types,
			'semester'   => [$selectedSemester],
			'resource'   => [$selectedResource],
			'teacher'    => [array_key_first($teachers) ?? ''],
			'type'       => [array_key_first($types) ?? ''],
			'validation' => \Config\Services::validation(),
		];
	}

	public function getCodesValidation()
	{
		return [
			'semestres'   => $this->semestreModel->getAllSemesterCodes(),
			'ressources'  => $this->ressourceModel->getAllResourceCodes(),
			'enseignants' => $this->enseignantModel->getAllTeacherCodes(),
			'types'       => ['MACHINE', 'PAPIER', 'ORAL'],
		];
	}

	public function creerDs($donnees)
	{
		$semesterId = $this->semestreModel->getIdByCode($donnees['semester']);
		if (!$semesterId) {
			return ['erreur' => 'Semestre invalide'];
		}

		$enseignant = $this->enseignantModel->find($donnees['teacher']);
		if (!$enseignant) {
			return ['erreur' => 'Enseignant invalide'];
		}

		$dureeMinutes = $this->convertirDureeEnMinutes($donnees);

		$dsId = $this->dsModel->creerDs([
			'id_semestre'     => $semesterId,
			'date_ds'         => $donnees['date'],
			'heure_debut'     => $donnees['start'],
			'duree_minutes'   => $dureeMinutes,
			'type_exam'       => $donnees['type'],
			'code_ressource'  => $donnees['resource'],
			'code_enseignant' => $donnees['teacher'],
		]);

		if (!$dsId) {
			return ['erreur' => 'Erreur lors de la création du DS'];
		}

		$absents     = $donnees['absent'] ?? [];
		$justifies   = $donnees['justifie'] ?? [];
		$nomsAbsents = $this->enregistrerAbsences($dsId, $absents, $justifies);

		$this->notificationService->notifierCreationDs($enseignant, [
			'id_ds'          => $dsId,
			'date_ds'        => $donnees['date'],
			'heure_debut'    => $donnees['start'],
			'code_ressource' => $donnees['resource'],
			'type_exam'      => $donnees['type'],
			'duree_minutes'  => $dureeMinutes,
		], $nomsAbsents);

		$etatInitial = (count($absents) === 0) ? 'REFUSE' : 'EN ATTENTE';
		$this->dsModel->setEtat($dsId, $etatInitial);

		return ['id_ds' => $dsId];
	}

	public function getDonneesModification($id, $perPage, $keyword)
	{
		$ds = $this->dsModel->getDsWithDetails($id);
		if (!$ds) {
			return null;
		}

		return [
			'students'   => $this->etudiantModel->getStudentsWithAbsenceForDsBySemester($ds['semestre_code'], $id, $perPage, $keyword),
			'pager'      => $this->etudiantModel->pager,
			'keyword'    => $keyword,
			'ds'         => $ds,
			'types'      => ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'],
			'validation' => \Config\Services::validation(),
		];
	}

	public function getDonneesErreurModification($id, $perPage, $keyword, $validator)
	{
		return [
			'students'   => $this->etudiantModel->getStudentsWithAbsenceForDs($id, $perPage, $keyword),
			'pager'      => $this->etudiantModel->pager,
			'keyword'    => $keyword,
			'ds'         => $this->dsModel->getDsWithDetails($id),
			'types'      => ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'],
			'validation' => $validator,
		];
	}

	public function getDsAvecDetails($id)
	{
		return $this->dsModel->getDsWithDetails($id);
	}

	public function modifierDs($id, $ds, $donnees)
	{
		$dureeMinutes = $this->convertirDureeEnMinutes($donnees);

		$succes = $this->dsModel->majDs($id, [
			'date_ds'       => $donnees['date'],
			'heure_debut'   => $donnees['start'],
			'duree_minutes' => $dureeMinutes,
			'type_exam'     => $donnees['type'],
		]);

		if (!$succes) {
			return false;
		}

		$this->absenceModel->where('id_ds', $id)->delete();

		$absents     = $donnees['absent'] ?? [];
		$justifies   = $donnees['justifie'] ?? [];
		$nomsAbsents = $this->enregistrerAbsences($id, $absents, $justifies);

		$etatInitial = (count($absents) === 0) ? 'REFUSE' : 'EN ATTENTE';
		$this->dsModel->setEtat($id, $etatInitial);

		$enseignant = [
			'nom'   => $ds['enseignant_nom'],
			'email' => $this->enseignantModel->getEmailByCode($ds['enseignant_code']),
		];

		$this->notificationService->notifierModificationDs($enseignant, [
			'id_ds'         => $id,
			'ancienne_date' => $ds['date_ds'],
			'date_ds'       => $donnees['date'],
			'heure_debut'   => $donnees['start'],
			'type_exam'     => $donnees['type'],
			'duree_minutes' => $dureeMinutes,
		], $nomsAbsents);

		return true;
	}

	public function refuserRattrapage($id)
	{
		$ds = $this->dsModel->find($id);
		if (!$ds) {
			return null;
		}

		return $this->dsModel->setEtat($id, 'REFUSE');
	}

	public function getRessourcesParSemestre($semester)
	{
		return $this->ressourceModel->getResourcesBySemesterForAjax($semester);
	}

	public function getEnseignantsParRessource($resource)
	{
		$teachers = $this->enseignantModel->getTeachersByResourceCode($resource);

		$result = [];
		foreach ($teachers as $teacher) {
			$result[] = [
				'code'     => $teacher['code_enseignant'],
				'fullname' => $teacher['prenom'] . ' ' . $teacher['nom'],
			];
		}

		return $result;
	}

	public function getEtudiantsParSemestre($semester, $keyword)
	{
		return $this->etudiantModel->getStudentsBySemesterForAjax($semester, $keyword);
	}

	/**
	 * Erreurs liées aux horaires, par champ du formulaire (vide si tout est bon)
	 */
	public function verifierHoraire($donnees)
	{
		$erreurs = [];
		$duree   = $this->convertirDureeEnMinutes($donnees);

		if ($duree === 0) {
			$erreurs['duration'] = 'La durée doit être supérieure à 0.';
		} elseif (!$this->dsModel->horaireValide($donnees['start'], $duree)) {
			$erreurs['start'] = 'Le DS doit se dérouler entièrement entre '
				. DsModel::HEURE_MIN . ' et ' . DsModel::HEURE_MAX . ' (début + durée).';
		}

		if (!$this->dsModel->estPasse($donnees['date'], $donnees['start'])) {
			$erreurs['date'] = 'On ne peut saisir un DS qu\'une fois qu\'il a eu lieu.';
		}

		return $erreurs;
	}

	private function convertirDureeEnMinutes($donnees)
	{
		return (int) $donnees['duration_hours'] * 60 + (int) $donnees['duration_minutes'];
	}

	private function enregistrerAbsences($dsId, $absents, $justifies)
	{
		$nomsAbsents = [];

		foreach ($absents as $studentCode => $value) {
			$isJustified = isset($justifies[$studentCode]) ? 1 : 0;
			$this->absenceModel->markAbsent($dsId, $studentCode, $isJustified);
			$nomsAbsents[] = $this->etudiantModel->getNameByCode($studentCode);
		}

		return $nomsAbsents;
	}
}
