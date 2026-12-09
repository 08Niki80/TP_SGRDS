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
}