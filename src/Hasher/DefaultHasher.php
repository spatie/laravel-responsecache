<?php

namespace Spatie\ResponseCache\Hasher;

use Illuminate\Http\Request;
use Spatie\ResponseCache\CacheProfiles\CacheProfile;

class DefaultHasher implements RequestHasher
{
    public function __construct(
        protected CacheProfile $cacheProfile,
    ) {
        //
    }

    public function getHashFor(Request $request): string
    {
        $strings = [
            'responsecache',
            $request->getHost(),
            $this->getNormalizedRequestUri($request),
            $request->getMethod(),
            $this->getCacheNameSuffix($request),
        ];

        return hash('xxh128', implode('-', $strings));
    }

    protected function getNormalizedRequestUri(Request $request): string
    {
        $queryString = $this->getNormalizedQueryString($request);

        if ($queryString !== '') {
            $queryString = '?'.$queryString;
        }

        return $request->getBaseUrl().$request->getPathInfo().$queryString;
    }

    protected function getNormalizedQueryString(Request $request): string
    {
        $queryString = $request->getQueryString();

        if ($queryString === null || $queryString === '') {
            return '';
        }

        $ignoredParameters = config('responsecache.ignored_query_parameters', []);

        if (empty($ignoredParameters)) {
            return $queryString;
        }

        // Filter the pairs of the query string itself: parse_str() would turn dots and spaces in names
        // into underscores, giving `?filter.name=a` and `?filter_name=a` the same hash.
        $parameters = array_filter(
            explode('&', $queryString),
            function (string $parameter) use ($ignoredParameters): bool {
                $name = preg_replace('/\[.*\]$/s', '', urldecode(explode('=', $parameter, 2)[0]));

                return ! in_array($name, $ignoredParameters, true);
            },
        );

        return implode('&', $parameters);
    }

    protected function getCacheNameSuffix(Request $request): string
    {
        if ($request->attributes->has('responsecache.cacheNameSuffix')) {
            return $request->attributes->get('responsecache.cacheNameSuffix');
        }

        return $this->cacheProfile->useCacheNameSuffix($request);
    }
}
