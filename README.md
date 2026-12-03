# FuryStream Video for phpBB

Let your members drop FuryStream videos into forum posts with one short tag. Made for phpBB 3.3 board owners. It only embeds the official player; it never uploads or changes videos.

## Install

1. Download `furystream-video-1.0.0.zip` from the [latest release](https://github.com/furysdk/furystream-phpbb/releases) and unzip it. You get a `furystream/video/` folder.
2. Upload that folder to your forum, so the files end up in `ext/furystream/video/` (for example `ext/furystream/video/composer.json`).
3. In the admin area open **Customise → Manage extensions**, find **FuryStream Video** and click **Enable**.

To remove it: Disable, then **Delete data**. This also removes the BBCodes.

## Use it in 3 minutes

In any post, write:

```
[fs]abcDEF123456[/fs]
```

`[fury]abcDEF123456[/fury]` works the same. Replace `abcDEF123456` with the file id of your video (the part after `file=` in its embed link). The post then shows the video player. You do not need an API key for this.

Both tags also appear as buttons below the editor.

### Browse your videos (optional)

1. Open **Extensions → FuryStream → Settings** in the admin area.
2. Paste a read-only API key (starts with `fsk_`) and save. Scopes: `account:read`, `files:read`, `stats:read`, `earnings:read`. You can create one in your FuryStream account.
3. Open **FuryStream → My videos**. Use the **Copy** button next to a video and paste the tag into a post.

The key is kept on your server, shown only in masked form, and never put on a forum page.

## FAQ

**Do I need an API key?** No. Only the "My videos" list needs one.

**Can people paste anything into the tag?** No. Only letters, digits, `-` and `_` are accepted, and the player address is fixed.

**The video does not show.** Check the file id, and that the video is playable on FuryStream. Posts written before you enabled the extension need to be edited and saved again.

**Which versions work?** phpBB 3.3 and PHP 7.1.3 or newer.

**How do I check the code?** Run `php tests/run.php`.

## License

MIT. See `LICENSE`.
