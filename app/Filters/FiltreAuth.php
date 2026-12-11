<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Refuse l'accès aux routes protégées si l'utilisateur n'est pas connecté.
 * Avec un argument (filtreAuth:DE ou filtreAuth:ENS), la route est aussi réservée à ce rôle.
 */
class FiltreAuth implements FilterInterface
{
	public function before(RequestInterface $request, $arguments = null)
	{
		$session = session();

		if (! $session->get('connected')) {
			// Une page ouverte depuis un lien (mail au responsable d'un DS) s'affiche après la connexion,
			// mais pas un appel JavaScript, qui n'accepte pas de HTML
			if ($request->getMethod() === 'GET' && str_contains($request->getHeaderLine('Accept'), 'text/html')) {
				$session->setTempdata('redirect_after_login', uri_string(), 300);
			}

			return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
		}

		if (! empty($arguments) && ! in_array($session->get('fonction'), $arguments, true)) {
			return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
		}
	}

	public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
	{
	}
}
