<?php

namespace Aaditya\Cms\Utils;

use HTMLPurifier;
use HTMLPurifier_Config;

class HtmlSanitizer
{
    private $purifier;

    public function __construct()
    {
        $config = HTMLPurifier_Config::createDefault();
        
        $config->set('HTML.Allowed', 'p,br,strong,em,u,s,a[href|target],ul,ol,li,h1,h2,h3,h4,h5,h6,blockquote,pre,code,img[src|alt|width|height],span[style],div[style|class],sub,sup,table,thead,tbody,tr,th,td');
        
        // Allow certain CSS properties for Quill formatting
        $config->set('CSS.AllowedProperties', 'color,background-color,text-align,font-size,font-family,font-weight,font-style,text-decoration,margin,padding');
        
        // Allow safe URLs
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        
        // Set cache directory to improve performance
        $cacheDir = __DIR__ . '/../../cache/htmlpurifier';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        $config->set('Cache.SerializerPath', $cacheDir);
        
        $this->purifier = new HTMLPurifier($config);
    }

    /**
     * Sanitize HTML content (for Quill rich text)
     */
    public function sanitize($html)
    {
        return $this->purifier->purify($html);
    }

    /**
     * Clean and format HTML for storage
     */
    public function clean($html)
    {
        // First sanitize
        $clean = $this->sanitize($html);
        
        // Trim whitespace
        $clean = trim($clean);
        
        return $clean;
    }
}
