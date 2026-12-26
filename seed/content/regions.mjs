import { b, p, a, h2, ul, callout, doc, nodeId } from '../lib.mjs';

export default {
    'docs-intro': doc(
        p('Guides tested against the code they describe, so what they say is what the release does.'),
        callout('note', "These are the guides in Teme's repository, brought here from its newest release."),
        h2('What these marks mean'),
        ul(
            [b('Checked by CI'), " The image's automated build runs the page's steps."],
            [b('Checked by tests'), ' Automated tests check the page against the code: its commands, settings, files and services exist.'],
            [b('Run on Dokploy'), ' Someone installed Teme from the page on a real server of that platform, and it ran.'],
            [b('Not yet proved'), ' Nothing has run it yet. The page opens by saying what is not known.'],
        ),
    ),

    'blog-intro': doc(
        p('Announcements and release notes. The full changelog of every release is on ', a('GitHub', 'https://github.com/temecms/teme/releases'), '.'),
    ),
    'home-latest': doc(
        { type: 'featured-posts', attrs: { id: nodeId(), heading: 'From the blog', source: 'latest', items: [], type: 'post', termId: null, count: 3, images: false } },
    ),
};
