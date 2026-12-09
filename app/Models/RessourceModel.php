<?php

namespace App\Models;

use CodeIgniter\Model;

class RessourceModel extends Model
{
    protected $table      = 'ressource';
    protected $primaryKey = 'cod_ressource';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['cod_ressource', 'nom_ressource'];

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
        return $this->orderBy('cod_ressource', 'ASC')->findAll();
    }

    public function getRessource($codRessource)
    {
        return $this->find($codRessource);
    }

    public function creerRessource($data)
    {
        return $this->insert($data);
    }

    public function majRessource($codRessource, $data)
    {
        return $this->update($codRessource, $data);
    }

    public function supprimerRessource($codRessource)
    {
        return $this->delete($codRessource);
    }
}