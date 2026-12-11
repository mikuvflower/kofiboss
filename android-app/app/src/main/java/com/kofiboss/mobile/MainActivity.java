package com.kofiboss.mobile;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.os.Bundle;
import android.text.InputType;
import android.view.Gravity;
import android.view.ViewGroup;
import android.view.inputmethod.EditorInfo;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

public class MainActivity extends Activity {
    private static final String PREFS_NAME = "kofiboss_app";
    private static final String SERVER_URL_KEY = "server_url";
    private static final String DEFAULT_SERVER_URL = "http://192.168.1.5/Kofiboss/public/";
    private static final int GREEN = Color.rgb(24, 139, 74);

    private WebView webView;
    private String serverUrl;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        getWindow().setStatusBarColor(GREEN);
        getWindow().setNavigationBarColor(Color.WHITE);

        SharedPreferences preferences = getSharedPreferences(PREFS_NAME, MODE_PRIVATE);
        String savedServerUrl = preferences.getString(SERVER_URL_KEY, DEFAULT_SERVER_URL);
        serverUrl = normalizeServerUrl(savedServerUrl);
        if (serverUrl == null) {
            serverUrl = DEFAULT_SERVER_URL;
            preferences.edit().putString(SERVER_URL_KEY, serverUrl).apply();
        }

        buildScreen();
        webView.loadUrl(serverUrl);
    }

    private void buildScreen() {
        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setBackgroundColor(Color.WHITE);

        LinearLayout toolbar = new LinearLayout(this);
        toolbar.setGravity(Gravity.CENTER_VERTICAL);
        toolbar.setPadding(dp(16), 0, dp(8), 0);
        toolbar.setBackgroundColor(GREEN);

        TextView title = new TextView(this);
        title.setText(R.string.app_name);
        title.setTextColor(Color.WHITE);
        title.setTextSize(18);
        title.setTypeface(null, android.graphics.Typeface.BOLD);
        toolbar.addView(title, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.MATCH_PARENT, 1));

        Button serverButton = new Button(this);
        serverButton.setText(R.string.server_button);
        serverButton.setTextColor(Color.WHITE);
        serverButton.setBackgroundTintList(android.content.res.ColorStateList.valueOf(Color.rgb(41, 156, 91)));
        serverButton.setOnClickListener(view -> showServerDialog());
        toolbar.addView(serverButton, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(44)));

        webView = new WebView(this);
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(true);
        settings.setAllowContentAccess(false);
        settings.setSupportZoom(false);

        webView.setWebChromeClient(new WebChromeClient());
        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                return handleNavigation(request.getUrl());
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    Toast.makeText(
                        MainActivity.this,
                        "Can't reach the PC. Check the same Wi-Fi and the server address.",
                        Toast.LENGTH_LONG
                    ).show();
                }
            }
        });

        root.addView(toolbar, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(56)));
        root.addView(webView, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1));
        setContentView(root);
    }

    private boolean handleNavigation(Uri url) {
        if (sameOrigin(Uri.parse(serverUrl), url)) {
            return false;
        }

        if ("https".equals(url.getScheme()) || "http".equals(url.getScheme())) {
            try {
                startActivity(new Intent(Intent.ACTION_VIEW, url));
            } catch (ActivityNotFoundException exception) {
                Toast.makeText(this, "No browser is available for this link.", Toast.LENGTH_SHORT).show();
            }
        }
        return true;
    }

    private void showServerDialog() {
        EditText addressInput = new EditText(this);
        addressInput.setSingleLine(true);
        addressInput.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        addressInput.setImeOptions(EditorInfo.IME_ACTION_DONE);
        addressInput.setHint(DEFAULT_SERVER_URL);
        addressInput.setText(serverUrl);
        addressInput.setSelection(addressInput.getText().length());
        addressInput.setPadding(dp(18), dp(12), dp(18), dp(12));

        AlertDialog dialog = new AlertDialog.Builder(this)
            .setTitle("Kofiboss server")
            .setMessage("Enter the PC's Wi-Fi IP address, not localhost. Your phone must be on the same Wi-Fi.")
            .setView(addressInput)
            .setNegativeButton("Cancel", null)
            .setPositiveButton("Connect", null)
            .create();

        dialog.setOnShowListener(ignored -> dialog.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(view -> {
            String normalizedUrl = normalizeServerUrl(addressInput.getText().toString());
            if (normalizedUrl == null) {
                addressInput.setError("Use the PC's Wi-Fi URL, for example 192.168.1.5/Kofiboss/public/; not localhost.");
                return;
            }

            serverUrl = normalizedUrl;
            getSharedPreferences(PREFS_NAME, MODE_PRIVATE)
                .edit()
                .putString(SERVER_URL_KEY, serverUrl)
                .apply();
            webView.loadUrl(serverUrl);
            dialog.dismiss();
        }));
        dialog.show();
    }

    private String normalizeServerUrl(String input) {
        String value = input.trim();
        if (value.isEmpty()) {
            return null;
        }
        if (!value.contains("://")) {
            value = "http://" + value;
        }

        Uri uri = Uri.parse(value);
        String scheme = uri.getScheme();
        String host = uri.getHost();
        if (host == null
            || uri.getUserInfo() != null
            || uri.getQuery() != null
            || uri.getFragment() != null
            || (!"http".equals(scheme) && !"https".equals(scheme))) {
            return null;
        }
        if ("http".equals(scheme) && !isPrivateLanHost(host)) {
            return null;
        }
        if (uri.getPort() > 65535) {
            return null;
        }

        String path = uri.getPath();
        if (path == null || path.isEmpty()) {
            path = "/";
        } else if (!path.endsWith("/")) {
            path += "/";
        }
        return uri.buildUpon().path(path).build().toString();
    }

    private boolean isPrivateLanHost(String host) {
        if (host.endsWith(".local")) {
            return true;
        }
        String[] parts = host.split("\\.");
        if (parts.length != 4) {
            return false;
        }

        int[] octets = new int[4];
        try {
            for (int i = 0; i < parts.length; i++) {
                octets[i] = Integer.parseInt(parts[i]);
                if (octets[i] < 0 || octets[i] > 255) {
                    return false;
                }
            }
        } catch (NumberFormatException exception) {
            return false;
        }

        return octets[0] == 10
            || (octets[0] == 192 && octets[1] == 168)
            || (octets[0] == 172 && octets[1] >= 16 && octets[1] <= 31);
    }

    private boolean sameOrigin(Uri first, Uri second) {
        return first.getHost() != null
            && second.getHost() != null
            && first.getScheme().equalsIgnoreCase(second.getScheme())
            && first.getHost().equalsIgnoreCase(second.getHost())
            && effectivePort(first) == effectivePort(second);
    }

    private int effectivePort(Uri uri) {
        if (uri.getPort() != -1) {
            return uri.getPort();
        }
        return "https".equalsIgnoreCase(uri.getScheme()) ? 443 : 80;
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    @Override
    public void onBackPressed() {
        if (webView != null && webView.canGoBack()) {
            webView.goBack();
            return;
        }
        super.onBackPressed();
    }

    @Override
    protected void onDestroy() {
        if (webView != null) {
            webView.destroy();
        }
        super.onDestroy();
    }
}
