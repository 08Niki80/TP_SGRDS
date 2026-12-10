<?php

namespace App\Models;

use CodeIgniter\Model;

class RattrapageModel extends Model
{
	public const ETATS = [
		'PREVU'      => 'Prévu',
		'REFUSE'     => 'Annulé',
		'TERMINE'    => 'Terminé',
		'EN ATTENTE' => 'En attente',
	];

	protected $table      = 'rattrapage';
	protected $primaryKey = 'id_rattrapage';

	protected $useAutoIncrement = true;

	protected $returnType     = 'array';
	protected $useSoftDeletes = false;

	protected $allowedFields = [
		'date_rattrapage',
		'heure_debut',
		'duree_minutes',
		'salle',
		'type_exam',
		'etat',
		'date_creation',
		'id_semestre',
		'code_enseignant',
	];

	protected bool $allowEmptyInserts = false;
	protected bool $updateOnlyChanged = true;

	protected $useTimestamps = false;
	protected $dateFormat    = 'datetime';
	protected $createdField  = 'date_creation';
	protected $updatedField  = '';
	protected $deletedField  = 'deleted_at';

	protected $validationRules      = [];
	protected $validationMessages   = [];
	protected $skipValidation       = false;
	protected $cleanValidationRules = true;

	protected $allowCallbacks = true;
	protected $beforeInsert   = [];
	protected $afterInsert    = [];
	protected $beforeUpdate   = [];
	protected $afterUpdate    = [];
	protected $beforeFind     = [];
	protected $afterFind      = [];
	protected $beforeDelete   = [];
	protected $afterDelete    = [];

	public function getAll()
	{
		return $this->orderBy('date_rattrapage', 'DESC')->findAll();
	}

	public function getRattrapage($idRattrapage)
	{
		return $this->find($idRattrapage);
	}

	public function getBySemestre($idSemestre)
	{
		return $this->where('id_semestre', $idSemestre)->orderBy('date_rattrapage', 'DESC')->findAll();
	}

	public function getByEnseignant($codeEnseignant)
	{
		return $this->where('code_enseignant', $codeEnseignant)->orderBy('date_rattrapage', 'DESC')->findAll();
	}

	public function getByEtat($etat)
	{
		return $this->where('etat', $etat)->orderBy('date_rattrapage', 'ASC')->findAll();
	}

	public function creerRattrapage($data)
	{
		return $this->insert($data);
	}

	public function majRattrapage($idRattrapage, $data)
	{
		return $this->update($idRattrapage, $data);
	}

	public function supprimerRattrapage($idRattrapage)
	{
		return $this->delete($idRattrapage);
	}

	/**
	 * Récupère la liste des rattrapages avec pagination et filtres
	 */
	public function getRattrapagesPagines(int $perPage, array $filters = [])
	{
		$this->select('
			rattrapage.id_rattrapage,
			rattrapage.date_rattrapage,
			rattrapage.duree_minutes,
			rattrapage.heure_debut,
			rattrapage.salle,
			rattrapage.etat,
			rattrapage.type_exam,
			enseignant.nom as enseignant_nom,
			enseignant.prenom as enseignant_prenom,
			semestre.code_semestre as semestre_code
		');

		$this->select("STRING_AGG(DISTINCT ressource.code_ressource, ', ') as code_ressource", false);
		$this->select("STRING_AGG(DISTINCT ressource.nom_ressource, ', ') as nom_ressource", false);
		$this->select('MIN(ds.date_ds) as date_ds', false);

		$this->join('ds', 'ds.id_rattrapage = rattrapage.id_rattrapage', 'left');
		$this->join('ressource', 'ressource.code_ressource = ds.code_ressource', 'left');
		$this->join('enseignant', 'enseignant.code_enseignant = rattrapage.code_enseignant');
		$this->join('semestre', 'semestre.id_semestre = rattrapage.id_semestre');

		if (!empty($filters['keyword'])) {
			$this->groupStart()
				 ->like('ressource.nom_ressource', $filters['keyword'], 'both', null, true)
				 ->orLike('enseignant.nom', $filters['keyword'], 'both', null, true)
				 ->orLike('ressource.code_ressource', $filters['keyword'], 'both', null, true)
				 ->groupEnd();
		}

		if (!empty($filters['resource'])) {
			$this->where('ds.code_ressource', $filters['resource']);
		}

		if (!empty($filters['semester'])) {
			$this->where('semestre.code_semestre', $filters['semester']);
		}

		if (!empty($filters['teacher'])) {
			$this->where('rattrapage.code_enseignant', $filters['teacher']);
		}

		if (!empty($filters['date_debut'])) {
			$this->where('rattrapage.date_rattrapage >=', $filters['date_debut']);
		}

		if (!empty($filters['date_fin'])) {
			$this->where('rattrapage.date_rattrapage <=', $filters['date_fin']);
		}

		if (!empty($filters['etat'])) {
			$this->where('rattrapage.etat', $filters['etat']);
		}

		if (!empty($filters['student'])) {
			// rattrapages auxquels l'étudiant est convoqué (mail_envoye = sélectionné pour le rattrapage)
			$etudiant = $filters['student'];
			$this->whereIn('rattrapage.id_rattrapage', static function ($builder) use ($etudiant) {
				return $builder->select('ds.id_rattrapage')
					->from('ds')
					->join('absence', 'absence.id_ds = ds.id_ds')
					->join('etudiant', 'etudiant.code_etudiant = absence.code_etudiant')
					->where('absence.mail_envoye', true)
					->groupStart()
						->like('etudiant.nom', $etudiant, 'both', null, true)
						->orLike('etudiant.prenom', $etudiant, 'both', null, true)
						->orLike('etudiant.code_etudiant', $etudiant, 'both', null, true)
					->groupEnd();
			});
		}

		$this->groupBy('rattrapage.id_rattrapage, enseignant.code_enseignant, semestre.id_semestre');

		$this->orderBy('rattrapage.date_rattrapage', 'DESC');

		$results = $this->paginate($perPage, 'default');

		foreach ($results as &$row) {
			$row['duree_formatee'] = $this->formatDuree($row['duree_minutes']);
		}

		return $results;
	}

	/**
	 * Récupère un rattrapage avec tous ses détails
	 * (avec les informations du premier DS rattrapé : id_ds, date, ressource)
	 */
	public function getRattrapageAvecDetails(int $id)
	{
		$this->select('
			rattrapage.*,
			ds.id_ds,
			ds.date_ds,
			ds.type_exam as ds_type_exam,
			ressource.code_ressource,
			ressource.nom_ressource,
			enseignant.code_enseignant as enseignant_code,
			enseignant.nom as enseignant_nom,
			enseignant.prenom as enseignant_prenom,
			semestre.id_semestre,
			semestre.code_semestre as semestre_code
		');

		$this->join('ds', 'ds.id_rattrapage = rattrapage.id_rattrapage');
		$this->join('ressource', 'ressource.code_ressource = ds.code_ressource');
		$this->join('enseignant', 'enseignant.code_enseignant = rattrapage.code_enseignant');
		$this->join('semestre', 'semestre.id_semestre = rattrapage.id_semestre');

		$result = $this->where('rattrapage.id_rattrapage', $id)->first();

		if ($result) {
			$result['duree_formatee'] = $this->formatDuree($result['duree_minutes']);
			$result['enseignant_complet'] = $result['enseignant_prenom'] . ' ' . $result['enseignant_nom'];
		}

		return $result;
	}

	/**
	 * Rattrapages non refusés auxquels un étudiant est convoqué à une date donnée.
	 */
	public function getRattrapagesEtudiantParDate(string $codeEtudiant, string $date, ?int $exclureId = null): array
	{
		$builder = $this->db->table('rattrapage r')
			->select('r.id_rattrapage, r.heure_debut, r.duree_minutes')
			->join('ds', 'ds.id_rattrapage = r.id_rattrapage')
			->join('absence a', 'a.id_ds = ds.id_ds')
			->where('a.code_etudiant', $codeEtudiant)
			->where('a.mail_envoye', true)
			->where('r.etat !=', 'REFUSE')
			->where('r.heure_debut IS NOT NULL', null, false)
			->where('r.date_rattrapage >=', $date . ' 00:00:00')
			->where('r.date_rattrapage <', date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00');

		if ($exclureId !== null) {
			$builder->where('r.id_rattrapage !=', $exclureId);
		}

		return $builder->get()->getResultArray();
	}

	/**
	 * Met à jour l'état d'un rattrapage
	 */
	public function updateEtat(int $id, string $etat)
	{
		return $this->update($id, ['etat' => $etat]);
	}

	/**
	 * Formate la durée en HH:MM ou 1h30
	 */
	private function formatDuree(int $minutes): string
	{
		$heures = floor($minutes / 60);
		$mins = $minutes % 60;
		return $heures . 'h' . sprintf('%02d', $mins);
	}

	/**
	 * Passe à TERMINE les rattrapages dont la date est passée
	 * (un rattrapage refusé reste refusé)
	 */
	public function updateEtatParDate()
	{
		$now = date('Y-m-d');

		$sql = "SELECT id_rattrapage
				FROM rattrapage
				WHERE date_rattrapage < ? AND etat != 'TERMINE' AND etat != 'REFUSE'";

		$query = $this->db->query($sql, [$now]);
		$rattrapages = $query->getResultArray();

		foreach ($rattrapages as $rattrapage) {
			$this->updateEtat($rattrapage['id_rattrapage'], 'TERMINE');
		}
	}
}
