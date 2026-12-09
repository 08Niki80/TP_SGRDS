<?php

namespace App\Models;

use CodeIgniter\Model;

class DsModel extends Model
{
    protected $table      = 'ds';
    protected $primaryKey = 'id_ds';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'date_ds',
        'heure_debut',
        'duree_minutes',
        'type_exam',
        'etat',
        'id_semestre',
        'code_ressource',
        'code_enseignant',
        'id_rattrapage',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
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
        return $this->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getDs($idDs)
    {
        return $this->find($idDs);
    }

    public function getBySemestre($idSemestre)
    {
        return $this->where('id_semestre', $idSemestre)->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getByEnseignant($codeEnseignant)
    {
        return $this->where('code_enseignant', $codeEnseignant)->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getByRessource($codRessource)
    {
        return $this->where('code_ressource', $codRessource)->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getByRattrapage($idRattrapage)
    {
        return $this->where('id_rattrapage', $idRattrapage)->findAll();
    }

    public function creerDs($data)
    {
        return $this->insert($data);
    }

    public function majDs($idDs, $data)
    {
        return $this->update($idDs, $data);
    }

    public function supprimerDs($idDs)
    {
        return $this->delete($idDs);
    }

    // -------------------------------------------------------------------
    //  Méthodes reprises de l'ancien DsModel
    //  (noms de colonnes adaptés au nouveau schéma ; createDs et updateDs
    //  ne sont pas recopiées : creerDs et majDs ci-dessus font la même chose)
    // -------------------------------------------------------------------

    /**
     * Récupère la liste des DS avec pagination et filtres
     */
    public function getPaginatedDS(int $perPage, array $filters = [])
    {
        $this->select('
            ds.id_ds,
            ressource.code_ressource,
            ressource.nom_ressource,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            semestre.code_semestre as semestre_code,
            ds.etat,
            (SELECT COUNT(*) FROM absence WHERE absence.id_ds = ds.id_ds) as nb_absences
        ');

        $this->join('ressource', 'ressource.code_ressource = ds.code_ressource');
        $this->join('enseignant', 'enseignant.code_enseignant = ds.code_enseignant');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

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
            $this->where('ds.code_enseignant', $filters['teacher']);
        }

        if (!empty($filters['date_debut'])) {
            $this->where('ds.date_ds >=', $filters['date_debut']);
        }

        if (!empty($filters['date_fin'])) {
            $this->where('ds.date_ds <=', $filters['date_fin']);
        }

        $this->orderBy('ds.date_ds', 'DESC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['duree_formatee'] = $this->formatDuree($row['duree_minutes']);
        }

        return $results;
    }

    /**
     * Récupère un DS avec tous ses détails
     */
    public function getDsWithDetails(int $id)
    {
        $this->select('
            ds.id_ds,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            ressource.code_ressource,
            ressource.nom_ressource,
            enseignant.code_enseignant as enseignant_code,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            semestre.id_semestre,
            semestre.code_semestre as semestre_code
        ');

        $this->join('ressource', 'ressource.code_ressource = ds.code_ressource');
        $this->join('enseignant', 'enseignant.code_enseignant = ds.code_enseignant');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        $result = $this->where('ds.id_ds', $id)->first();

        if ($result) {
            $result['duree_formatee'] = $this->formatDuree($result['duree_minutes']);
            $result['enseignant_complet'] = $result['enseignant_prenom'] . ' ' . $result['enseignant_nom'];
        }

        return $result;
    }

    /**
     * Formate la durée en HH:MM
     */
    private function formatDuree(int $minutes): string
    {
        $heures = floor($minutes / 60);
        $mins = $minutes % 60;
        return sprintf('%02d:%02d', $heures, $mins);
    }

    public function setEtat(int $idDs, string $etat)
    {
        if (empty($etat) || !is_string($etat)) {
            throw new \InvalidArgumentException('L\'état ne peut pas être vide et doit être une chaîne.');
        }

        if (!$idDs) {
            return false;
        }

        return $this->update($idDs, ['etat' => $etat]);
    }

    public function updateEtatByRattrapageDate()
    {
        $now = date('Y-m-d');

        // 1) DS dont le rattrapage est passé → état TERMINE
        $sqlTermine = "SELECT ds.id_ds
                       FROM ds
                       JOIN rattrapage ON ds.id_rattrapage = rattrapage.id_rattrapage
                       WHERE rattrapage.date_rattrapage < ?";

        $queryTermine = $this->db->query($sqlTermine, [$now]);
        $dsTermines = $queryTermine->getResultArray();

        foreach ($dsTermines as $row) {
            $this->setEtat($row['id_ds'], 'TERMINE');
        }

        // 2) DS avec rattrapage futur → état PREVU
        $sqlPrevu = "SELECT ds.id_ds
                     FROM ds
                     JOIN rattrapage ON ds.id_rattrapage = rattrapage.id_rattrapage
                     WHERE rattrapage.date_rattrapage >= ?";

        $queryPrevu = $this->db->query($sqlPrevu, [$now]);
        $dsPrevus = $queryPrevu->getResultArray();

        foreach ($dsPrevus as $row) {
            $this->setEtat($row['id_ds'], 'PREVU');
        }
    }

    /**
     * Vérifie et corrige les DS sans absences qui ne sont pas en état REFUSE
     */
    public function updateEtatByAbsences()
    {
        $sql = "SELECT ds.id_ds
                FROM ds 
                LEFT JOIN absence ON absence.id_ds = ds.id_ds
                WHERE ds.etat != 'REFUSE' 
                AND ds.etat IS NOT NULL
                GROUP BY ds.id_ds 
                HAVING COUNT(absence.id_ds) = 0";

        $query = $this->db->query($sql);
        $dsSansAbsences = $query->getResultArray();

        foreach ($dsSansAbsences as $row) {
            $this->setEtat($row['id_ds'], 'REFUSE');
        }
    }
}
