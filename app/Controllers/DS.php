<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Auth;

class DS extends BaseController
{
	protected $dsService;
	protected $authController;

	public function __construct()
	{
		helper(['form']);

		$this->dsService      = service('ds');
		$this->authController = new Auth();
	}

	public function index()
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}

		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$filters = [
			'keyword'    => $this->request->getGet('keyword') ?? '',
			'resource'   => $this->request->getGet('resource') ?? '',
			'semester'   => $this->request->getGet('semester') ?? '',
			'teacher'    => $this->request->getGet('teacher') ?? '',
			'date_debut' => $this->request->getGet('date_debut') ?? '',
			'date_fin'   => $this->request->getGet('date_fin') ?? '',
		];

		$data = $this->dsService->getDonneesListe($filters, $perPage);

		return view('ds/index', $data);
	}

	public function detail($id = null)
	{
		if ($this->authController->estConnecte()) {
			session()->setTempdata('redirect_after_login', 'ds/detail/' . $id, 300);
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}

		if (!$id) {
			return redirect()->to('ds')->with('error', 'ID du DS non spécifié');
		}

		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$keyword = $this->request->getGet('keyword') ?? '';

		$data = $this->dsService->getDetailsDs($id, $perPage, $keyword);
		if (!$data) {
			return redirect()->to('ds')->with('error', 'DS non trouvé');
		}

		return view('ds/detail', $data);
	}

	public function ajout()
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}
		if ($this->authController->estDE()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}

		$perPage  = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$keyword  = $this->request->getGet('keyword') ?? '';
		$semester = $this->request->getGet('semester') ?? 'S1';

		$data = $this->dsService->getDonneesAjout($semester, $perPage, $keyword);

		return view('ds/ajout', $data);
	}

	public function save()
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}
		if ($this->authController->estDE()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}

		$codes = $this->dsService->getCodesValidation();

		$rules = [
			'semester' => 'required|in_list[' . implode(',', $codes['semestres']) .   ']',
			'resource' => 'required|in_list[' . implode(',', $codes['ressources']) .  ']',
			'teacher'  => 'required|in_list[' . implode(',', $codes['enseignants']) . ']',
			'type'     => 'required|in_list[' . implode(',', $codes['types']) .       ']',
		] + $this->reglesHoraire();

		if (!$this->validate($rules) || !$this->controlerHoraire()) {
			return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
		}

		$resultat = $this->dsService->creerDs($this->request->getPost());

		if (isset($resultat['erreur'])) {
			return redirect()->back()->withInput()->with('error', $resultat['erreur']);
		}

		return redirect()->to('ds/detail/' . $resultat['id_ds'])->with('success', 'DS ajouté avec succès');
	}

	public function modifier($id)
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}
		if ($this->authController->estDE()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}

		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$keyword = $this->request->getGet('keyword') ?? '';

		$data = $this->dsService->getDonneesModification($id, $perPage, $keyword);
		if (!$data) {
			return redirect()->to('DS')->with('error', 'DS non trouvé');
		}

		return view('ds/modifier', $data);
	}

	public function update($id)
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}
		if ($this->authController->estDE()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}

		$ds = $this->dsService->getDsAvecDetails($id);
		if (!$ds) {
			return redirect()->to('DS')->with('error', 'DS non trouvé');
		}

		$rules = [
			'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
		] + $this->reglesHoraire();

		if (!$this->validate($rules) || !$this->controlerHoraire()) {
			$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
			$keyword = $this->request->getGet('keyword') ?? '';
			$data    = $this->dsService->getDonneesErreurModification($id, $perPage, $keyword, $this->validator);

			return view('ds/modifier', $data);
		}

		$succes = $this->dsService->modifierDs($id, $ds, $this->request->getPost());
		if (!$succes) {
			return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du DS');
		}

		return redirect()->to('ds/detail/' . $id)->with('success', 'DS modifié avec succès');
	}

	public function supprimer ($id)
	{
		if ($this->authController->estConnecte()) 
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		
		if ($this->authController->estDE()) 
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		

		$resultat = $this->dsService->supprimerDs((int) $id);

		if (!$resultat) 
			return redirect()->to('ds')->with('error', 'Erreur lors de la suppression du DS');

		return redirect()->to('ds')->with('success', 'DS supprimé avec succès');
	}

	public function validerRattrapage($id)
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}
		if ($this->authController->estENS()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}

		return redirect()->to('ds/detail/' . $id)->with('success', 'Rattrapage validé');
	}

	public function refuserRattrapage($id)
	{
		if ($this->authController->estConnecte()) {
			return redirect()->to('login')->with('error', 'Vous n\'êtes pas connecté.');
		}
		if ($this->authController->estENS()) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}
		if (!$id) {
			return redirect()->to('ds')->with('error', 'ID du DS non spécifié');
		}

		$result = $this->dsService->refuserRattrapage($id);
		if ($result === null) {
			return redirect()->to('ds')->with('error', 'DS non trouvé');
		}

		if ($result) {
			return redirect()->to('ds')->with('success', 'Rattrapage refusé avec succès. État du DS mis à jour.');
		}

		return redirect()->to('ds')->with('error', 'Erreur lors du refus du rattrapage.');
	}

	public function getResourcesBySemester()
	{
		$semester  = $this->request->getGet('semester');
		$resources = $this->dsService->getRessourcesParSemestre($semester);

		return $this->response->setJSON($resources);
	}

	public function getTeachersByResource()
	{
		$resource = $this->request->getGet('resource');
		$result   = $this->dsService->getEnseignantsParRessource($resource);

		return $this->response->setJSON($result);
	}

	public function getStudentsBySemester()
	{
		$semester = $this->request->getGet('semester');
		$keyword  = $this->request->getGet('keyword') ?? '';
		$students = $this->dsService->getEtudiantsParSemestre($semester, $keyword);

		return $this->response->setJSON($students);
	}

	/**
	 * Règles communes à l'ajout et à la modification d'un DS
	 */
	private function reglesHoraire(): array
	{
		return [
			'date'             => 'required|valid_date',
			'start'            => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
			'duration_hours'   => 'required|is_natural|less_than_equal_to[11]',
			'duration_minutes' => 'required|is_natural|less_than_equal_to[59]',
		];
	}

	/**
	 * Règles métier liées aux horaires, vérifiées une fois les formats validés
	 */
	private function controlerHoraire(): bool
	{
		$erreurs = $this->dsService->verifierHoraire($this->request->getPost());

		foreach ($erreurs as $champ => $message) {
			$this->validator->setError($champ, $message);
		}

		return $erreurs === [];
	}
}
