<?php

namespace App\Models;

use CodeIgniter\Model;

class SemestreModel extends Model
{
    protected $table      = 'semestre';
    protected $primaryKey = 'id_semestre';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['code_semestre', 'annee'];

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
        return $this->orderBy('annee', 'DESC')->orderBy('code_semestre', 'ASC')->findAll();
    }

    public function getSemestre($idSemestre)
    {
        return $this->find($idSemestre);
    }

    public function creerSemestre($data)
    {
        return $this->insert($data);
    }

    public function majSemestre($idSemestre, $data)
    {
        return $this->update($idSemestre, $data);
    }

    public function supprimerSemestre($idSemestre)
    {
        return $this->delete($idSemestre);
    }

    // -------------------------------------------------------------------
    //  Méthodes reprises de l'ancien SemestersModel
    //  (seuls les noms de colonnes ont été adaptés : code -> code_semestre)
    // -------------------------------------------------------------------

    public function getAllSemesters()
    {
        return $this->select('code_semestre')->findAll();
    }

    /**
     * Récupère tous les semestres pour un dropdown
     */
    public function getAllSemestersForDropdown(): array
    {
        $semesters = $this->select('code_semestre')->orderBy('code_semestre', 'ASC')->findAll();
        $dropdown = [];
        foreach ($semesters as $semester) {
            $dropdown[$semester['code_semestre']] = $semester['code_semestre'];
        }
        return $dropdown;
    }

    /**
     * Récupère tous les codes de semestres pour la validation
     */
    public function getAllSemesterCodes(): array
    {
        $semesters = $this->select('code_semestre')->findAll();
        return array_column($semesters, 'code_semestre');
    }

    /**
     * Récupère l'ID d'un semestre par son code
     */
    public function getIdByCode(string $code): ?int
    {
        $semester = $this->where('code_semestre', $code)->first();
        return $semester ? (int) $semester['id_semestre'] : null;
    }
}
