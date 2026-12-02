<?php
/**
 * Plugin Name: Domus, invio moduli e archivio richieste
 * Description: Endpoint REST POST /wp-json/domus/v1/richiesta per i 7 moduli del sito Domus Real Estate. Salva ogni richiesta come record privato in bacheca WP e invia email immediata a info@domusrealestate.it.
 */
if (!defined('ABSPATH')) exit;

// 1. Archivio privato delle richieste ricevute dal sito (cosi nessuna richiesta va persa)
add_action('init', function () {
	register_post_type('domus_richiesta', [
		'labels' => [
			'name' => 'Richieste sito',
			'singular_name' => 'Richiesta',
			'menu_name' => 'Richieste sito',
			'all_items' => 'Tutte le richieste',
			'not_found' => 'Nessuna richiesta ricevuta',
		],
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 9,
		'menu_icon' => 'dashicons-email-alt',
		'supports' => ['title', 'editor'],
		'capabilities' => ['create_posts' => 'do_not_allow'],
		'map_meta_cap' => true,
	]);
});

// 2. Endpoint REST pubblico con validazione, anti-spam honeypot e CORS consentiti
add_action('rest_api_init', function () {
	register_rest_route('domus/v1', '/richiesta', [
		'methods' => 'POST',
		'permission_callback' => '__return_true',
		'callback' => function (WP_REST_Request $req) {
			$dati = $req->get_json_params();
			if (!is_array($dati)) $dati = $req->get_body_params();

			// Anti-spam honeypot: se il campo invisibile e compilato, finge ok senza salvare
			if (!empty($dati['_sito_web'])) {
				return new WP_REST_Response(['ok' => true], 200);
			}

			$origine = sanitize_text_field($dati['_origine'] ?? 'Modulo sito');
			$pagina  = sanitize_text_field($dati['_pagina'] ?? '');
			$nome    = sanitize_text_field($dati['nome'] ?? '');
			$email   = sanitize_email($dati['email'] ?? '');
			$tel     = sanitize_text_field($dati['telefono'] ?? ($dati['contatto'] ?? ''));

			if (!$nome && !$email && !$tel) {
				return new WP_REST_Response(['ok' => false, 'errore' => 'Inserisci almeno un recapito.'], 400);
			}

			// Costruisce riepilogo pulito di tutti i campi inviati
			$righe = [];
			$righe[] = "Origine: $origine";
			if ($pagina) $righe[] = "Pagina: $pagina";
			$righe[] = 'Data: ' . wp_date('d/m/Y H:i');
			$righe[] = str_repeat('-', 40);
			foreach ($dati as $k => $v) {
				if (str_starts_with((string) $k, '_')) continue;
				$val = is_array($v) ? implode(', ', array_map('sanitize_text_field', $v)) : sanitize_textarea_field((string) $v);
				if ($val === '') continue;
				$righe[] = ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . $val;
			}
			$testo = implode("\n", $righe);

			$titolo = trim("[$origine] " . ($nome ?: ($tel ?: $email)));
			wp_insert_post([
				'post_type'    => 'domus_richiesta',
				'post_status'  => 'private',
				'post_title'   => $titolo,
				'post_content' => $testo,
			]);

			$dest = apply_filters('domus_destinatario_moduli', get_option('domus_email_richieste', 'info@domusrealestate.it'));
			$headers = ['Content-Type: text/plain; charset=UTF-8'];
			if ($email && is_email($email)) {
				$headers[] = 'Reply-To: ' . ($nome ? "$nome <$email>" : $email);
			}
			wp_mail($dest, "Nuova richiesta dal sito: $titolo", $testo, $headers);

			return new WP_REST_Response(['ok' => true], 200);
		},
	]);
});

// 3. CORS per il dominio principale e l'anteprima Hostinger / GitHub Pages
add_filter('rest_pre_serve_request', function ($served, $result, $request) {
	if (strpos($request->get_route(), '/domus/v1/') !== 0) return $served;
	$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
	$ammessi = [
		'https://www.domusrealestate.it',
		'https://domusrealestate.it',
		'https://darkslategray-scorpion-230635.hostingersite.com',
		'https://keryxdesign.github.io',
	];
	if (in_array($origin, $ammessi, true)) {
		header("Access-Control-Allow-Origin: $origin");
		header('Access-Control-Allow-Methods: POST, OPTIONS');
		header('Access-Control-Allow-Headers: Content-Type');
	}
	return $served;
}, 10, 3);
