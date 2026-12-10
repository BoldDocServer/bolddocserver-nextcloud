# BoldDocServer for Nextcloud

Work with Word, Excel, PDF, PowerPoint and image files right inside Nextcloud, in your browser.

This app connects Nextcloud Files to your own BoldDocServer using the WOPI protocol (a standard way for web apps to open and save documents). Click a document in Nextcloud and it opens in the BoldDocServer editor. Your files stay in Nextcloud, and users need to install nothing.

<p align="center">
    <img width="840" src="screenshots/BoldDocServer-Nextcloud.png" alt="BoldDocServer for Nextcloud">
</p>

## BoldDocServer features

- View, edit, and auto-save Word documents with Syncfusion DOCX Editor.
- View, edit, and auto-save Excel workbooks with Syncfusion Spreadsheet Editor.
- View PDFs, add annotations and review changes, and save changes with Syncfusion PDF Viewer.
- View PowerPoint presentations with Syncfusion PPTX Editor.
- View, edit, and save images with Syncfusion Image Editor.
- Collaborative editing for Word, Excel, and PDF documents (requires Redis).
- Spell check for Word documents.
- Configurable auto-save and version-commit intervals.

## Supported file formats

The connector app currently recognizes these file extensions.

| Category | Extensions | What you can do |
| --- | --- | --- |
| Word and text | `docx`, `doc`, `dotx`, `docm`, `dotm`, `dot`, `rtf`, `html`, `htm`, `xml`, `txt` | View and edit |
| Spreadsheets | `xlsx`, `xls`, `csv`, `xlsm`, `xlsb` | View and edit |
| Presentations | `pptx`, `pptm`, `potx`, `potm` | View only. Editor is coming soon. |
| PDF | `pdf` | View, annotate and review |
| Images | `jpg`, `jpeg`, `png`, `svg`, `webp`, `bmp` | View and edit |

## Before you start

**On BoldDocServer**

- A running BoldDocServer, self-hosted as a **Docker container** and reachable over
  **HTTPS** with a valid certificate, for example `https://bolddocserver.example.com`.
  Follow BoldDocServer's own [Quick Start](https://docs.bolddocserver.com/quick-start) to set it up first. Typical prerequisites are
  Docker, certificates and an NGINX reverse proxy.
- For **real-time collaboration**: Redis must be enabled and configured. Without it, files still
  open and edit, but not together at the same time.

**On Nextcloud**

- A Nextcloud version supported by this app. The minimum is set in the app's
  `appinfo/info.xml` file (`min-version`).
- **Administrator** access to Nextcloud.
- **Shell access** to the Nextcloud server (SSH, or `docker exec` for Docker).
- `git`, `npm` and a current LTS release of **Node.js** on that server.
- If Nextcloud uses HTTPS, BoldDocServer must use HTTPS too. Browsers block mixed content.

Check your tools:

```bash
git --version
node --version
npm --version
```

## Integration

To integrate BoldDocServer with Nextcloud, clone this app into your Nextcloud apps folder, build it, and enable it.

Run these commands on the **Nextcloud server** (or inside the Nextcloud container).

1. Go to the Nextcloud `apps` folder.

   ```bash
   cd /var/www/html/apps             # official Nextcloud Docker image
   # cd /var/www/nextcloud/apps      # standard install
   ```

   Not sure where it is? Look for `apps_paths` in `config/config.php`.

2. Clone the BoldDocServer connector app repository.

   ```bash
   git clone https://github.com/BoldDocServer/bolddocserver-nextcloud.git bolddocserver
   cd bolddocserver
   ```

3. Install dependencies and build the app.

   ```bash
   npm install
   npm run build
   ```

4. Give the web server ownership of the app.

   ```bash
   cd ..
   chown -R www-data:www-data bolddocserver
   ```

   `www-data` is correct for Debian and Ubuntu. On RHEL, CentOS and similar systems use
   `apache` or `nginx`.

5. Enable the app. Choose **one** method.

   - **In the browser:** sign in as admin, open **Apps**, find **BoldDocServer** under
     *Disabled apps*, and click **Enable**.
   - **From the terminal:**

     ```bash
     sudo -u www-data php occ app:enable bolddocserver
     ```

     Run this from the Nextcloud root folder, for example `/var/www/nextcloud`.

> **Using Docker?** Run every command above inside the Nextcloud container, for example
> `docker exec -it <container-name> bash`. Run `occ` as `docker exec -u www-data <container-name> php occ ...`.
> Files you build inside the container are lost if the container is recreated, unless the
> `apps` folder is a mounted volume.

## Configuration

1. Sign in to Nextcloud as an **administrator**.
2. Open **Administration settings** and select **BoldDocServer**.
3. Enter the **HTTPS address** of your BoldDocServer, for example `https://bolddocserver.example.com`.
4. Click **Save**.
5. Open **Files** and click a supported file, such as a `.docx`. The editor should open.

BoldDocServer must be able to reach your Nextcloud address to read and save files. If your Nextcloud is behind a firewall or proxy, allow that connection.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| BoldDocServer is not in the Apps list | The folder is named `bolddocserver`, it is inside the `apps` folder, ownership is correct (step 4), and `bolddocserver/appinfo/info.xml` exists. |
| The app is listed but will not enable | Your Nextcloud version meets the minimum above. Check the Nextcloud log for the exact error. |
| Blank page, or the editor does not load | Both servers use HTTPS, the address has no typo or trailing path mistakes, and the browser can open the BoldDocServer address directly. |
| "Cannot connect" or the file will not save | Nextcloud and BoldDocServer can reach each other (firewall, proxy, DNS, self-signed certificate). |
| People cannot edit together | BoldDocServer's collaboration services (for example Redis) are enabled and configured. |
| `npm run build` fails | Run `node --version` and use a current LTS release. Delete the `node_modules` folder and run `npm install` again. |
| A file type will not open | Check that its extension is in the [supported formats](#supported-file-formats) table. |

Where to find logs:

- In Nextcloud: **Administration settings → Logging**
- On the server: `data/nextcloud.log` in your Nextcloud data folder

When you ask for help, include the Nextcloud version, the BoldDocServer version, and the
relevant log lines.

## Resources

- [BoldDocServer for Nextcloud](https://www.bolddocserver.com/integrations/nextcloud/): product overview and supported document types.
- [BoldDocServer documentation](https://www.bolddocserver.com/integrations/nextcloud-integration): setup and integration guide.
- [Report an issue with this app](https://github.com/BoldDocServer/bolddocserver-nextcloud/issues)
