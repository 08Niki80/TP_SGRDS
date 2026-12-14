<?php

namespace App\Services;

use App\Controllers\MailController;
use App\Models\AbsenceModel;
use App\Models\DsModel;
use App\Models\EnseignantModel;
use App\Models\EtudiantModel;
use App\Models\RattrapageModel;
use App\Models\RessourceModel;
use App\Models\SemestreModel;

class RattrapageService
{
	protected RattrapageModel $rattrapageModel;
	protected DsModel $dsModel;
	protected EnseignantModel $enseignantModel;
	protected EtudiantModel $etudiantModel;
	protected SemestreModel $semestreModel;
	protected RessourceModel $ressourceModel;
	protected AbsenceModel $absenceModel;
	protected MailController $mailController;

	public function __construct()
	{
		$this->rattrapageModel = new RattrapageModel();
		$this->dsModel         = new DsModel();
		$this->enseignantModel    = new EnseignantModel();
		$this->etudiantModel   = new EtudiantModel();
		$this->semestreModel   = new SemestreModel();
		$this->ressourceModel   = new RessourceModel();
		$this->absenceModel    = new AbsenceModel();
		$this->mailController    = new MailController();
	}

	public function getRole()
	{
		return $this->enseignantModel->getRole();
	}

	public function getDonneesListe(array $filters, int $perPage): array
	{
		$this->rattrapageModel->updateEtatParDate();

		return [
			'rattrapagesList' => $this->rattrapageModel->getRattrapagesPagines($perPage, $filters),
			'pager'           => $this->rattrapageModel->pager,
			'filters'         => $filters,
			'semesters'       => $this->semestreModel->getSemestresPourListe(),
			'resources'       => $this->ressourceModel->getRessourcesPourListe(),
			'teachers'        => $this->enseignantModel->getEnseignantsPourListe(),
			'etats'           => RattrapageModel::ETATS,
		];
	}

	public function getDsDetails($idDs): ?array
	{
		return $this->dsModel->getDsAvecDetails($idDs) ?: null;
	}

	public function getDonneesAjout($idDs): ?array
	{
		$ds = $this->getDsDetails($idDs);
		if (!$ds) {
			return null;
		}

		return [
			'DSInformation' => [
				'idDs'           => $ds['id_ds'],
				'idRattrapage'   => $ds['id_rattrapage'],
				'codeEnseignant' => $ds['enseignant_code'],
				'semester'       => $ds['semestre_code'],
				'resource'       => $ds['code_ressource'] . ' ' . $ds['nom_ressource'],
				'teacher'        => $ds['enseignant_complet'],
				'date'           => $ds['date_ds'],
				'type'           => $ds['type_exam'],
				'duration'       => $ds['duree_minutes'],
			],
			'students' => $this->etudiantModel->getEtudiantsParDs($idDs),
		];
	}

	public function getEtudiantsParDs($idDs): array
	{
		return $this->etudiantModel->getEtudiantsParDs($idDs);
	}

	public function creerRattrapage($idDs, array $post, array $dsInfo, array $students): bool
	{
		$data = [
			'id_semestre'     => $dsInfo['id_semestre'],
			'code_enseignant' => $dsInfo['enseignant_code'],
			'date_rattrapage' => $post['date'],
			'duree_minutes'   => $this->dureeEnMinutes($post['duration']),
			'heure_debut'     => $post['hour'],
			'etat'            => 'PREVU',
			'type_exam'       => $post['type'],
			'salle'           => $post['room'],
		];

		$rattrapageId = $this->rattrapageModel->creerRattrapage($data);
		if (!$rattrapageId) {
			return false;
		}

		$this->dsModel->majDs($idDs, ['id_rattrapage' => $rattrapageId]);

		$this->dsModel->setEtat($idDs, 'PREVU');

		foreach ($students as $student) {
			$codeEtudiant = $student['id'];
			$justified    = !empty($student['justifie'])
				&& (($post['justify'][$codeEtudiant] ?? null) === 'on') ? 1 : 0;

			$this->absenceModel->markPourRattrapage((int) $idDs, $codeEtudiant, $justified);

			if ($justified === 1) {
				$message = "<p>Bonjour {$student['prenom']} {$student['nom']},</p>"
					. "<p>Un rattrapage a été programmé pour le DS initialement prévu le {$dsInfo['date_ds']}.</p>"
					. "<p><b>Détails du rattrapage :</b><br>"
					. "Date : {$post['date']}<br>"
					. "Heure : {$post['hour']}<br>"
					. "Durée : {$post['duration']}<br>"
					. "Salle : {$post['room']}<br>"
					. "Type : {$post['type']}</p>"
					. "<p>Veuillez vous présenter à l'heure indiquée.</p>"
					. "<p>Cordialement,<br>L'équipe MySGRDS</p>";

				$this->mailController->sendMail($student['email'], 'Nouveau Rattrapage le ' . $post['date'], $message);
			}
		}

		return true;
	}

	public function refuserRattrapage($id): bool
	{
		if (!$this->rattrapageModel->find($id)) {
			return false;
		}

		$this->rattrapageModel->updateEtat($id, 'REFUSE');
		$rattrapage = $this->rattrapageModel->getRattrapageAvecDetails($id);
		$students   = $this->etudiantModel->getEtudiantsParDs($rattrapage['id_ds']);

		foreach ($students as $student) {
			$this->absenceModel->markPourRattrapage($rattrapage['id_ds'], $student['id'], 0);

			$message = "<p>Bonjour {$student['prenom']} {$student['nom']},</p>"
				. "<p>Le rattrapage initialement prévu le {$rattrapage['date_rattrapage']} pour le DS du {$rattrapage['date_ds']} a été annulé.</p>"
				. "<p>Cordialement,<br>L'équipe MySGRDS</p>";

			$this->mailController->sendMail(
				$student['email'],
				'Rattrapage ANNULÉ pour le DS du ' . $rattrapage['date_ds'],
				$message
			);
		}

		return true;
	}

	public function getDonneesDetail($id, int $perPage, string $keyword): ?array
	{
		$rattrapage = $this->rattrapageModel->getRattrapageAvecDetails($id);
		if (!$rattrapage) {
			return null;
		}

		return [
			'rattrapage' => $rattrapage,
			'students'   => $this->etudiantModel->getAbsentsEtRattrapesPaginesParDs($rattrapage['id_ds'], $perPage, $keyword),
			'pager'      => $this->etudiantModel->pager,
			'keyword'    => $keyword,
		];
	}

	public function getDonneesModification($id): ?array
	{
		$rattrapage = $this->rattrapageModel->getRattrapageAvecDetails($id);
		if (!$rattrapage) {
			return null;
		}

		return [
			'rattrapage' => $rattrapage,
			'students'   => $this->etudiantModel->getEtudiantsParDs($rattrapage['id_ds']),
		];
	}

	public function findRattrapage($id): ?array
	{
		return $this->rattrapageModel->find($id) ?: null;
	}

	public function getRattrapageAvecDetails($id): ?array
	{
		return $this->rattrapageModel->getRattrapageAvecDetails($id) ?: null;
	}

	public function modifierRattrapage($id, array $post, array $rattrapes): bool
	{
		$rattrapage = $this->rattrapageModel->getRattrapageAvecDetails($id);
		if (!$rattrapage) {
			return false;
		}

		$students = $this->etudiantModel->getEtudiantsParDs($rattrapage['id_ds']);
		$hasSelectedJustifiedStudent = false;
		foreach ($students as $student) {
			if (!empty($student['justifie']) && (($rattrapes[$student['id']] ?? null) === '1')) {
				$hasSelectedJustifiedStudent = true;
				break;
			}
		}

		if (!$hasSelectedJustifiedStudent) {
			return false;
		}

		$rattrapageData = [
			'date_rattrapage' => $post['date'],
			'duree_minutes'   => $this->dureeEnMinutes($post['duration']),
			'heure_debut'     => $post['hour'],
			'salle'           => $post['room'],
			'type_exam'       => $post['type'],
		];

		if (!$this->rattrapageModel->majRattrapage($id, $rattrapageData)) {
			return false;
		}

		$this->rattrapageModel->updateEtat($id, 'PREVU');

		$rattrapage = $this->rattrapageModel->getRattrapageAvecDetails($id);
		if (!$rattrapage) {
			return false;
		}

		foreach ($students as $student) {
			$codeEtudiant = $student['id'];
			$rattrape     = !empty($student['justifie'])
				&& (($rattrapes[$codeEtudiant] ?? null) === '1') ? 1 : 0;

			$this->absenceModel->markPourRattrapage($rattrapage['id_ds'], $codeEtudiant, $rattrape);

			$message = "<p>Bonjour {$student['prenom']} {$student['nom']},</p>"
				. "<p>Le rattrapage initialement prévu a été modifié. Voici les nouveaux détails :</p>"
				. "<p><b>Détails du rattrapage :</b><br>"
				. "Ressource : {$rattrapage['code_ressource']} {$rattrapage['nom_ressource']}<br>"
				. "Date : {$post['date']}<br>"
				. "Heure : {$post['hour']}<br>"
				. "Durée : {$post['duration']}<br>"
				. "Salle : {$post['room']}<br>"
				. "Type : {$post['type']}</p>"
				. "<p>Veuillez vous présenter à l'heure indiquée.</p>"
				. "<p>Cordialement,<br>L'équipe MySGRDS</p>";

			$this->mailController->sendMail($student['email'], 'Modification Rattrapage le ' . $post['date'], $message);
		}

		return true;
	}

	public function verifierHoraire(string $heure, string $duree): array
	{
		$minutes = $this->dureeEnMinutes($duree);

		if ($minutes === 0) {
			return ['duration' => 'La durée doit être supérieure à 0.'];
		}

		if (!$this->dsModel->horaireValide($heure, $minutes)) {
			return ['hour' => 'Le rattrapage doit se dérouler entièrement entre '
				. DsModel::HEURE_MIN . ' et ' . DsModel::HEURE_MAX . ' (début + durée).'];
		}

		return [];
	}

	private function dureeEnMinutes(string $duration): int
	{
		return $this->heureEnMinutes($duration);
	}

	private function heureEnMinutes(string $heure): int
	{
		[$heures, $minutes] = explode(':', $heure);
		return ((int) $heures * 60) + (int) $minutes;
	}

	private function minutesEnHeure(int $minutes): string
	{
		return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
	}

	public function getConflitsRattrapage(array $students, array $codesSelectionnes, string $date, string $heure, string $duree, ?int $exclureId = null): array
	{
		$debut   = $this->heureEnMinutes($heure);
		$fin     = $debut + $this->dureeEnMinutes($duree);
		$erreurs = [];

		foreach ($students as $student) {
			if (!in_array($student['id'], $codesSelectionnes, true)) {
				continue;
			}

			$autres = $this->rattrapageModel->getRattrapagesEtudiantParDate($student['id'], $date, $exclureId);

			foreach ($autres as $autre) {
				$autreDebut = $this->heureEnMinutes($autre['heure_debut']);
				$autreFin   = $autreDebut + (int) $autre['duree_minutes'];

				if ($debut < $autreFin && $autreDebut < $fin) {
					$erreurs[] = sprintf(
						'%s %s a déjà un rattrapage le %s de %s à %s.',
						strtoupper($student['nom']),
						ucfirst($student['prenom']),
						date('d/m/Y', strtotime($date)),
						$this->minutesEnHeure($autreDebut),
						$this->minutesEnHeure($autreFin)
					);
					break;
				}
			}
		}

		return $erreurs;
	}

	public function supprimerRattrapage(int $id) :bool
	{
		if (!$this->rattrapageModel->find($id))
			return false;

		$db = db_connect();
		$db->transStart();

		// les DS du rattrapage redeviennent en attente et leurs absents ne sont plus convoqués
		foreach ($this->dsModel->where('id_rattrapage', $id)->findAll() as $ds) {
			$this->dsModel->majDs($ds['id_ds'], ['id_rattrapage' => null, 'etat' => 'EN ATTENTE']);
			$this->absenceModel->where('id_ds', $ds['id_ds'])->set('mail_envoye', false)->update();
		}

		$this->rattrapageModel->supprimerRattrapage($id);

		$db->transComplete();

		return $db->transStatus();
	}
}