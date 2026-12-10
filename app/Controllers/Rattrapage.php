<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\RattrapageModel;

class Rattrapage extends BaseController
{
	protected $rattrapageService;
	protected Connexion $connexion;

	private const TYPES = [
		'MACHINE' => 'Machine',
		'ORAL'    => 'Oral',
		'PAPIER'  => 'Papier',
	];

	private const SALLES_PAR_TYPE = [
    'MACHINE' => ['712', '715', '718', '720', '722', '724', '727', '729', '731'],
    'PAPIER'  => ['619', '621'],
    'ORAL'    => ['602', '604', '617', '618', '702', '705', '706', '712', '715', '718', '720', '722', '724', '727', '729', '731'],
	];

	public function __construct()
	{
		helper(['form']);

		$this->rattrapageService = service('rattrapage');
		$this->connexion    = new Connexion();
	}

	private function verifAcces (bool $restrictEns = false)
	{
		if ($this->connexion->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}

		if ($restrictEns && $this->connexion->estENS()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}

		return null;
	}

	/**
	 * Seul l'enseignant attitré au DS (ou au rattrapage) peut le gérer, pas un collègue
	 */
	private function verifAttitre(string $codeEnseignant, string $retour)
	{
		if ($codeEnseignant !== session()->get('code')) {
			return redirect()->to($retour)->with('error', 'Seul l\'enseignant attitré peut gérer ce rattrapage.');
		}

		return null;
	}

	/**
	 * Un DS dont le rattrapage est déjà programmé n'en reçoit pas un second : on modifie l'existant
	 */
	private function verifSansRattrapage($idRattrapage)
	{
		if (!empty($idRattrapage)) {
			return redirect()->to('rattrapage/detail/' . $idRattrapage)->with('error', 'Un rattrapage est déjà programmé pour ce DS.');
		}

		return null;
	}

	private function regleSalle(): string
	{
		$type   = (string) $this->request->getPost('type');
		$salles = self::SALLES_PAR_TYPE[$type] ?? [];

		return 'required|in_list[' . implode(',', $salles) . ']';
	}

	private function verifierDateRattrapage($validation, string $date, string $dateDs): bool
	{
		if (strtotime($date) <= strtotime($dateDs)) {
			$validation->setError('date', 'La date du rattrapage doit être postérieure à celle du DS.');
			return false;
		}

		return true;
	}

	private function verifierHoraireRattrapage($validation, string $heure, string $duree): bool
	{
		$erreurs = $this->rattrapageService->verifierHoraire($heure, $duree);

		foreach ($erreurs as $champ => $message) {
			$validation->setError($champ, $message);
		}

		return $erreurs === [];
	}

	public function index()
	{
		if ($redirect = $this->verifAcces()) {
			return $redirect;
		}

		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$filters = [
			'keyword'    => $this->request->getGet('keyword') ?? '',
			'resource'   => $this->request->getGet('resource') ?? '',
			'semester'   => $this->request->getGet('semester') ?? '',
			'teacher'    => $this->request->getGet('teacher') ?? '',
			'date_debut' => $this->request->getGet('date_debut') ?? '',
			'date_fin'   => $this->request->getGet('date_fin') ?? '',
			'etat'       => $this->request->getGet('etat') ?? '',
			'student'    => trim($this->request->getGet('student') ?? ''),
		];

		// liste blanche : un état inconnu est ignoré
		if (!array_key_exists($filters['etat'], RattrapageModel::ETATS)) {
			$filters['etat'] = '';
		}

		$data = $this->rattrapageService->getDonneesListe($filters, $perPage);

		return view('rattrapage/index', $data);
	}

	public function ajout($idDs)
	{
		if ($redirect = $this->verifAcces(true)) {
			return $redirect;
		}

		$data = $this->rattrapageService->getDonneesAjout($idDs);
		if (!$data) {
			return redirect()->to('ds')->with('error', 'DS non trouvé');
		}
		if ($redirect = $this->verifAttitre($data['DSInformation']['codeEnseignant'], 'ds/detail/' . $idDs)) {
			return $redirect;
		}
		if ($redirect = $this->verifSansRattrapage($data['DSInformation']['idRattrapage'])) {
			return $redirect;
		}

		$data['types'] = self::TYPES;

		return view('rattrapage/ajout', $data);
	}

	public function save($idDs)
	{
		if ($redirect = $this->verifAcces(true)) {
			return $redirect;
		}

		$dsInfo = $this->rattrapageService->getDsDetails($idDs);
		if (!$dsInfo) {
			return redirect()->to('ds')->with('error', 'DS non trouvé');
		}
		if ($redirect = $this->verifAttitre($dsInfo['enseignant_code'], 'ds/detail/' . $idDs)) {
			return $redirect;
		}
		if ($redirect = $this->verifSansRattrapage($dsInfo['id_rattrapage'])) {
			return $redirect;
		}

		$post     = $this->request->getPost();
		$students = $this->rattrapageService->getEtudiantsParDs($idDs);

		$justifies = $post['justify'] ?? [];
		foreach ($students as $student) {
			if (!isset($justifies[$student['id']])) {
				$justifies[$student['id']] = 'off';
			}
		}
		$post['justify'] = $justifies;

		$rules = [
			'semester' => 'required|in_list[' . $dsInfo['semestre_code'] . ']',
			'resource' => 'required|in_list[' . $dsInfo['code_ressource'] . ' ' . $dsInfo['nom_ressource'] . ']',
			'teacher'  => 'required|in_list[' . $dsInfo['enseignant_complet'] . ']',
			'date'     => 'required|valid_date',
			'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
			'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
			'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
			'room'     => $this->regleSalle(),
		];

		$validation = \Config\Services::validation();
		$validation->setRules($rules);
		$isValid = $validation->run($post);

		$isValid = $isValid && $this->verifierDateRattrapage($validation, $post['date'], $dsInfo['date_ds']);
		$isValid = $isValid && $this->verifierHoraireRattrapage($validation, $post['hour'], $post['duration']);

		foreach ($post['justify'] as $val) 
		{
			if (!in_array($val, ['on', 'off'], true)) 
			{
				$validation->setError('justify', 'Valeur invalide pour justify');
				$isValid = false;
				break;
			}
		}

		$hasSelectedJustifiedStudent = false;
		foreach ($students as $student) {
			$studentId = $student['id'];
			if (!empty($student['justifie']) && ($post['justify'][$studentId] ?? null) === 'on') {
				$hasSelectedJustifiedStudent = true;
				break;
			}
		}

		if (!$hasSelectedJustifiedStudent) {
			$validation->setError('justify', 'Veuillez sélectionner au moins un étudiant avec une justification valide.');
			$isValid = false;
		}

		if ($isValid) {
			$codes = [];
			foreach ($students as $student) {
				if (!empty($student['justifie']) && ($post['justify'][$student['id']] ?? null) === 'on') {
					$codes[] = $student['id'];
				}
			}

			$conflits = $this->rattrapageService->getConflitsRattrapage($students, $codes, $post['date'], $post['hour'], $post['duration']);
			if ($conflits) {
				$validation->setError('justify', implode(' ', $conflits));
				$isValid = false;
			}
		}

		if (!$isValid) {
			$viewData = $this->rattrapageService->getDonneesAjout($idDs);
			$viewData['validation'] = $validation;
			$viewData['types'] = self::TYPES;
			$viewData['students'] = $students;
			$viewData['old_date'] = $post['date'] ?? '';
			$viewData['old_justify'] = $post['justify'];
			$viewData['old_room'] = $post['room'] ?? '';

			return view('rattrapage/ajout', $viewData);
		}

		if (!$this->rattrapageService->creerRattrapage($idDs, $post, $dsInfo, $students)) {
			return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du rattrapage');
		}

		return redirect()->to('rattrapage')->with('success', 'Rattrapage ajouté avec succès');
	}

	public function refuser($id)
	{
		if ($redirect = $this->verifAcces(true)) {
			return $redirect;
		}

		if (!$id) {
			return redirect()->to('rattrapage')->with('error', 'ID du rattrapage non spécifié');
		}

		$rattrapage = $this->rattrapageService->findRattrapage($id);
		if (!$rattrapage) {
			return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
		}
		if ($redirect = $this->verifAttitre($rattrapage['code_enseignant'], 'rattrapage/detail/' . $id)) {
			return $redirect;
		}

		$this->rattrapageService->refuserRattrapage($id);

		return redirect()->to('rattrapage')->with('success', 'Rattrapage annulé avec succès.');
	}

	public function detail($id)
	{
		if ($redirect = $this->verifAcces()) {
			return $redirect;
		}

		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$keyword = $this->request->getGet('keyword') ?? '';

		$data = $this->rattrapageService->getDonneesDetail($id, $perPage, $keyword);
		if (!$data) {
			return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
		}

		return view('rattrapage/detail', $data);
	}

	public function modifier($id)
	{
		if ($redirect = $this->verifAcces(true)) {
			return $redirect;
		}

		$data = $this->rattrapageService->getDonneesModification($id);
		if (!$data) {
			return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
		}
		if ($redirect = $this->verifAttitre($data['rattrapage']['code_enseignant'], 'rattrapage/detail/' . $id)) {
			return $redirect;
		}

		$data['types']      = self::TYPES;
		$data['validation'] = \Config\Services::validation();

		return view('rattrapage/modifier', $data);
	}

	public function update($id)
	{
		if ($redirect = $this->verifAcces(true)) {
			return $redirect;
		}

		$data = $this->rattrapageService->getDonneesModification($id);
		if (!$data) {
			return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
		}
		if ($redirect = $this->verifAttitre($data['rattrapage']['code_enseignant'], 'rattrapage/detail/' . $id)) {
			return $redirect;
		}

		$rules = [
			'date'     => 'required|valid_date',
			'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
			'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
			'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
			'room'     => $this->regleSalle(),
		];

		$post = $this->request->getPost();
		$rattrapes = $post['rattrape'] ?? [];
		if (!is_array($rattrapes)) {
			$rattrapes = [];
		}

		$validation = \Config\Services::validation();
		$validation->setRules($rules);
		$isValid = $validation->run($post);

		$isValid = $isValid && $this->verifierDateRattrapage($validation, $post['date'], $data['rattrapage']['date_ds']);
		$isValid = $isValid && $this->verifierHoraireRattrapage($validation, $post['hour'], $post['duration']);

		$hasSelectedJustifiedStudent = false;
		foreach ($data['students'] as $student) {
			if (!empty($student['justifie']) && (($rattrapes[$student['id']] ?? null) === '1')) {
				$hasSelectedJustifiedStudent = true;
				break;
			}
		}

		if (!$hasSelectedJustifiedStudent) {
			$validation->setError('rattrape', 'Veuillez sélectionner au moins un étudiant avec une justification valide.');
			$isValid = false;
		}

		if ($isValid) {
			$codes = [];
			foreach ($data['students'] as $student) {
				if (!empty($student['justifie']) && (($rattrapes[$student['id']] ?? null) === '1')) {
					$codes[] = $student['id'];
				}
			}

			$conflits = $this->rattrapageService->getConflitsRattrapage($data['students'], $codes, $post['date'], $post['hour'], $post['duration'], (int) $id);
			if ($conflits) {
				$validation->setError('rattrape', implode(' ', $conflits));
				$isValid = false;
			}
		}

		if (!$isValid) {
			return view('rattrapage/modifier', array_merge($data, [
				'types'         => self::TYPES,
				'validation'    => $validation,
				'old_rattrapes' => $rattrapes,
			]));
		}

		if (!$this->rattrapageService->modifierRattrapage($id, $post, $rattrapes)) {
			return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du rattrapage');
		}

		return redirect()->to('rattrapage/detail/' . $id)->with('success', 'Rattrapage modifié avec succès');
	}

	public function supprimer ($id)
	{
		if ($redirect = $this->verifAcces(true)) {
			return $redirect;
		}

		$rattrapage = $this->rattrapageService->findRattrapage($id);
		if (!$rattrapage) {
			return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
		}
		if ($redirect = $this->verifAttitre($rattrapage['code_enseignant'], 'rattrapage/detail/' . $id)) {
			return $redirect;
		}

		$resultat = $this->rattrapageService->supprimerRattrapage((int) $id);

		if (!$resultat) 
			return redirect()->to('rattrapage')->with('error', 'Erreur lors de la suppression du rattrapage');

		return redirect()->to('rattrapage')->with('success', 'Rattrapage supprimé avec succès');
	}
}