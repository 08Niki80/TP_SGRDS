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

	protected $allowedFields = ['code_ressource', 'nom_ressource'];

	protected bool $allowEmptyInserts = false;
	protected bool $updateOnlyChanged = true;

	protected $useTimestamps = false;
	protected $dateFormat    = 'datetime';
	protected $createdField  = 'created_at';
	protected $updatedField  = 'updated_at';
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
		return $this->orderBy('code_ressource', 'ASC')->findAll();
	}

	public function getRessource($codeRessource)
	{
		return $this->find($codeRessource);
	}

	public function creerRessource($data)
	{
		return $this->insert($data);
	}

	public function majRessource($codeRessource, $data)
	{
		return $this->update($codeRessource, $data);
	}

	public function supprimerRessource($codeRessource)
	{
		return $this->delete($codeRessource);
	}

	public function getAllResourcesBySemesters(string $semesterCode)
	{
		$numSemestre = substr($semesterCode, 1);

		return $this->select('ressource.code_ressource, ressource.nom_ressource')
					->like('ressource.code_ressource', 'R' . $numSemestre . '.', 'after')
					->findAll();
	}

	/**
	 * Récupère toutes les ressources pour un dropdown
	 */
	public function getAllResourcesForDropdown(): array
	{
		$resources = $this->select('code_ressource, nom_ressource')->orderBy('code_ressource', 'ASC')->findAll();
		$dropdown = [];
		foreach ($resources as $resource) {
			$dropdown[$resource['code_ressource']] = $resource['nom_ressource'];
		}
		return $dropdown;
	}

	/**
	 * Récupère tous les codes de ressources pour la validation
	 */
	public function getAllResourceCodes(): array
	{
		$resources = $this->select('code_ressource')->findAll();
		return array_column($resources, 'code_ressource');
	}

	/**
	 * Récupère les ressources par semestre pour un dropdown
	 */
	public function getResourcesBySemesterForDropdown(string $semesterCode): array
	{
		$resources = $this->getAllResourcesBySemesters($semesterCode);

		if (empty($resources)) {
			return $this->getAllResourcesForDropdown();
		}

		$dropdown = [];
		foreach ($resources as $resource) {
			$dropdown[$resource['code_ressource']] = $resource['nom_ressource'];
		}
		return $dropdown;
	}

	/**
	 * Récupère les ressources par semestre pour AJAX
	 */
	public function getResourcesBySemesterForAjax(string $semesterCode): array
	{
		$resources = $this->getAllResourcesBySemesters($semesterCode);

		if (empty($resources)) {
			$resources = $this->findAll();
		}

		$result = [];
		foreach ($resources as $resource) {
			$result[] = [
				'code' => $resource['code_ressource'],
				'nom' => $resource['nom_ressource'],
			];
		}
		return $result;
	}

	public function getNameByCode(string $code): ?string
	{
		$resource = $this->where('code_ressource', $code)->first();
		return $resource ? $resource['nom_ressource'] : null;
	}
}
