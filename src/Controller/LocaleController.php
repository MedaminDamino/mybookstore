<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LocaleController extends AbstractController
{
    #[Route('/switch-locale/{locale}', name: 'switch_locale', requirements: ['locale' => 'en|fr|ar'])]
    public function switchLocale(string $locale, Request $request): Response
    {
        // Store locale in session
        $session = $request->getSession();
        $session->set('_locale', $locale);

        // Get the referer (previous URL) or default to home
        $referer = $request->headers->get('referer');
        if ($referer && str_starts_with($referer, $request->getSchemeAndHttpHost())) {
            // Parse the referer URL
            $refererUrl = parse_url($referer);
            $refererPath = $refererUrl['path'] ?? '/';
            $refererQuery = $refererUrl['query'] ?? '';
            
            // Remove existing locale from query if present
            parse_str($refererQuery, $queryParams);
            $queryParams['_locale'] = $locale;
            
            // Build new URL with locale parameter
            $newUrl = $request->getSchemeAndHttpHost() . $refererPath;
            if (!empty($queryParams)) {
                $newUrl .= '?' . http_build_query($queryParams);
            }
            
            return $this->redirect($newUrl);
        }

        // Fallback to home page - locale will be set from session
        return $this->redirectToRoute('home');
    }
}
