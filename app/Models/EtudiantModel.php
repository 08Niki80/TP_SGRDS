<?php

namespace App\Models;

use CodeIgniter\Model;

class EtudiantModel extends Model
{
    protected $table      = 'etudiant';
    protected $primaryKey = 'code_etudiant';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['code_etudiant', 'nom', 'prenom', 'email', 'classe', 'id_semestre'];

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
        return $this->orderBy('nom', 'ASC')->orderBy('prenom', 'ASC')->findAll();
    }

    public function getEtudiant($codeEtudiant)
    {
        return $this->find($codeEtudiant);
    }

    public function getBySemestre($idSemestre)
    {
        return $this->where('id_semestre', $idSemestre)->orderBy('nom', 'ASC')->findAll();
    }

    public function getByClasse($classe)
    {
        return $this->where('classe', $classe)->orderBy('nom', 'ASC')->findAll();
    }

    public function creerEtudiant($data)
    {
        return $this->insert($data);
    }

    public function majEtudiant($codeEtudiant, $data)
    {
        return $this->update($codeEtudiant, $data);
    }

    public function supprimerEtudiant($codeEtudiant)
    {
        return $this->delete($codeEtudiant);
    }

    // -------------------------------------------------------------------
    //  Méthodes reprises de l'ancien StudentsModel
    //  Colonnes adaptées : code -> code_etudiant, s.code -> s.code_semestre,
    //  absencejustifie -> absence_justifie, rattrape -> mail_envoye.
    //  Les booléens PostgreSQL sont renvoyés en 't'/'f' (et (bool) 'f' vaut true en PHP) :
    //  on les convertit en entier dans le SELECT avec CAST(... AS INTEGER).
    //  Recherches par mot-clé insensibles à la casse (dernier paramètre de like() à true).
    // -------------------------------------------------------------------

    /**
     * Récupère les étudiants absents pour un DS spécifique
     */
    public function getPaginatedStudentsByDSiD(int $ds_id, int $perPage, ?string $keyword = null)
    {
        $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            etudiant.email,
            1 as absent,
            COALESCE(CAST(a.absence_justifie AS INTEGER), 0) as justifie,
            COALESCE(CAST(a.mail_envoye AS INTEGER), 0) as rattrape
        ')
        ->join('absence a', 'etudiant.code_etudiant = a.code_etudiant')
        ->where('a.id_ds', $ds_id);

        if ($keyword) {
            $this->groupStart()
                 ->like('etudiant.nom', $keyword, 'both', null, true)
                 ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                 ->orLike('etudiant.classe', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        $this->orderBy('etudiant.nom', 'asc');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['absent'] = (bool) $row['absent'];
            $row['justifie'] = (bool) $row['justifie'];
            $row['rattrape'] = (bool) $row['rattrape'];
        }

        return $results;
    }

    /**
     * Récupère les étudiants avec leur statut d'absence pour un DS spécifique (tous les étudiants)
     */
    public function getStudentsWithAbsenceForDs(int $idDs, int $perPage, ?string $keyword = null): array
    {
        $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            etudiant.email,
            (CASE WHEN a.code_etudiant IS NOT NULL THEN 1 ELSE 0 END) as absent,
            COALESCE(CAST(a.absence_justifie AS INTEGER), 0) as justifie
        ');

        $this->join('absence a', 'etudiant.code_etudiant = a.code_etudiant AND a.id_ds = ' . $idDs, 'left');

        if ($keyword) {
            $this->groupStart()
                 ->like('etudiant.nom', $keyword, 'both', null, true)
                 ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                 ->orLike('etudiant.classe', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        $this->orderBy('absent', 'DESC');
        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['absent'] = (bool) $row['absent'];
            $row['justifie'] = (bool) $row['justifie'];
        }

        return $results;
    }

    public function getStudentsWithAbsenceForDsBySemester(string $semester_code, int $idDs, int $perPage, ?string $keyword = null): array
    {
        $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            (CASE WHEN a.code_etudiant IS NOT NULL THEN 1 ELSE 0 END) as absent,
            COALESCE(CAST(a.absence_justifie AS INTEGER), 0) as justifie
        ');

        $this->join('absence a', 'etudiant.code_etudiant = a.code_etudiant AND a.id_ds = ' . $idDs, 'left');
        $this->join('semestre s', 's.id_semestre = etudiant.id_semestre')
             ->where('s.code_semestre', $semester_code);

        if ($keyword) {
            $this->groupStart()
                 ->like('etudiant.nom', $keyword, 'both', null, true)
                 ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                 ->orLike('etudiant.classe', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        $this->orderBy('absent', 'DESC');
        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['absent'] = (bool) $row['absent'];
            $row['justifie'] = (bool) $row['justifie'];
        }

        return $results;
    }

    /**
     * Récupère les étudiants par semestre pour le formulaire d'ajout DS
     */
    public function getPaginatedStudentsBySemester(string $semester_code, int $perPage, ?string $keyword = null)
    {
        $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            etudiant.email
        ')
        ->join('semestre s', 's.id_semestre = etudiant.id_semestre')
        ->where('s.code_semestre', $semester_code);

        if ($keyword) {
            $this->groupStart()
                 ->like('etudiant.nom', $keyword, 'both', null, true)
                 ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                 ->orLike('etudiant.classe', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        $this->orderBy('etudiant.nom', 'asc');
        $this->orderBy('etudiant.prenom', 'asc');

        $results = $this->paginate($perPage, 'default');

        // Initialiser absent et justifie à false pour le formulaire d'ajout
        foreach ($results as &$row) {
            $row['absent'] = false;
            $row['justifie'] = false;
        }

        return $results;
    }

    /**
     * Récupère uniquement les étudiants absents pour un DS spécifique
     */
    public function getAbsentStudentsForDs(int $idDs, int $perPage, ?string $keyword = null): array
    {
        $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            1 as absent,
            COALESCE(CAST(a.absence_justifie AS INTEGER), 0) as justifie
        ');

        // Jointure obligatoire, car on ne veut que les absents
        $this->join('absence a', 'etudiant.code_etudiant = a.code_etudiant AND a.id_ds = ' . $idDs, 'inner');

        if ($keyword) {
            $this->groupStart()
                ->like('etudiant.nom', $keyword, 'both', null, true)
                ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                ->orLike('etudiant.classe', $keyword, 'both', null, true)
                ->groupEnd();
        }

        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['absent'] = true; // obligatoirement absent
            $row['justifie'] = (bool) $row['justifie'];
        }

        return $results;
    }

    /**
     * Récupère les étudiants par semestre pour AJAX
     */
    public function getStudentsBySemesterForAjax(string $semester_code, ?string $keyword = null): array
    {
        $builder = $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe
        ')
        ->join('semestre s', 's.id_semestre = etudiant.id_semestre')
        ->where('s.code_semestre', $semester_code);

        if ($keyword) {
            $this->groupStart()
                 ->like('etudiant.nom', $keyword, 'both', null, true)
                 ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                 ->orLike('etudiant.classe', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        $this->orderBy('etudiant.nom', 'asc');
        $this->orderBy('etudiant.prenom', 'asc');

        return $this->findAll();
    }

    /**
     * Récupère les étudiants absents convoqués au rattrapage d'un DS
     */
    public function getPaginatedAbsentStudentsAndRattrapeByDSiD(int $ds_id, int $perPage, ?string $keyword = null)
    {
        $this->select('
            etudiant.code_etudiant as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            etudiant.email,
            1 as absent,
            COALESCE(CAST(a.absence_justifie AS INTEGER), 0) as justifie
        ')
        ->join('absence a', 'etudiant.code_etudiant = a.code_etudiant')
        ->where('a.id_ds', $ds_id)
        ->where('a.mail_envoye', true);

        if ($keyword) {
            $this->groupStart()
                 ->like('etudiant.nom', $keyword, 'both', null, true)
                 ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                 ->orLike('etudiant.classe', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        $this->orderBy('etudiant.nom', 'asc');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['absent'] = (bool) $row['absent'];
            $row['justifie'] = (bool) $row['justifie'];
        }

        return $results;
    }

    public function getNameByCode(string $code): ?string
    {
        $student = $this->where('code_etudiant', $code)->first();
        return $student ? $student['nom'] . ' ' . $student['prenom'] : null;
    }
}
