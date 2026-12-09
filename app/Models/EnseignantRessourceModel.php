<?php

namespace App\Models;

use CodeIgniter\Model;

class EnseignantRessourceModel extends Model
{
    protected $table      = 'enseignant_ressource';
    protected $primaryKey = 'code_enseignant';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['code_enseignant', 'code_ressource'];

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
        return $this->findAll();
    }

    public function getRessourcesParEnseignant($codeEnseignant)
    {
        return $this->where('code_enseignant', $codeEnseignant)->findAll();
    }

    public function getEnseignantsParRessource($codeRessource)
    {
        return $this->where('code_ressource', $codeRessource)->findAll();
    }

    public function associer($codeEnseignant, $codeRessource)
    {
        return $this->insert([
            'code_enseignant' => $codeEnseignant,
            'code_ressource'   => $codeRessource,
        ]);
    }

    public function dissocier($codeEnseignant, $codeRessource)
    {
        return $this->where([
            'code_enseignant' => $codeEnseignant,
            'code_ressource'   => $codeRessource,
        ])->delete();
    }
}