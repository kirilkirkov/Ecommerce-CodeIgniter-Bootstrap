<?php

/*
 * @Author:    Kiril Kirkov
 *  Gitgub:    https://github.com/kirilkirkov
 */
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Filemanager extends ADMIN_Controller
{

    public function index()
    {
        $this->login_check();
        $data = array();
        $head = array();
        $head['title'] = 'Administration - File Manager';
        $head['description'] = '!';
        $head['keywords'] = '';

        $this->load->view('_parts/header', $head);
        $this->load->view('advanced_settings/filemanager', $data);
        $this->load->view('_parts/footer');
        $this->saveHistory('Go to File Manager');
    }

    /*
     * elFinder backend (ajax)
     * Must stay behind login_check(), it gives access to all site files
     */

    public function connector()
    {
        $this->login_check();

        // PHP messages would break the JSON response, they are still logged
        ini_set('display_errors', 0);

        require_once FCPATH . 'assets/elFinder-2.1.70/php/autoload.php';

        $ftpHosts = (array) $this->config->item('elfinder_ftp_allowed_hosts');
        if (!empty($ftpHosts)) {
            elFinder::$netDrivers['ftp'] = 'FTP';
        }

        $connector = new elFinderConnector(new elFinder(array(
            // Use the cookie settings of our session, by default elFinder makes the cookie "Secure" and breaks the login over http
            'session' => new elFinderSession(array(
                'cookieParams' => session_get_cookie_params()
            )),
            'bind' => array(
                // Prevent SSRF, connect only to hosts from elfinder_ftp_allowed_hosts
                'netmount.pre' => function ($cmd, &$args) use ($ftpHosts) {
                    if ($args['protocol'] !== 'netunmount' && (isset($args['options']['host']) || !in_array($args['host'], $ftpHosts, true))) {
                        return array(
                            'preventexec' => true,
                            'results' => array('error' => 'Host not allowed. Please update the configuration file. (elfinder_ftp_allowed_hosts)')
                        );
                    }
                }
            ),
            'roots' => array(
                array(
                    'driver' => 'LocalFileSystem',
                    'path' => FCPATH,
                    // No 'URL' option, files are opened through this method and not directly
                    'tmbURL' => base_url('.tmb/'),
                    'winHashFix' => DIRECTORY_SEPARATOR !== '/',
                    'uploadDeny' => array('all'),
                    'uploadAllow' => array('image', 'text/plain'),
                    'uploadOrder' => array('deny', 'allow'),
                    // Hide files and folders starting with dot
                    'accessControl' => function ($attr, $path, $data, $volume, $isDir, $relpath) {
                        if (strpos(basename($path), '.') === 0 && strlen($relpath) !== 1) {
                            return !($attr == 'read' || $attr == 'write');
                        }
                        return null;
                    }
                )
            )
        )));
        $connector->run();
    }

}
